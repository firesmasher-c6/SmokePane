<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\User;
use Illuminate\Support\Facades\File;

/**
 * Limits what an administrator may do. An administrator with no role is a super admin with full access;
 * one with a role gets only what the role grants. Anything not listed here is for super admins only.
 */
class Roles
{
    /**
     * Group => [title, admin path, description, permission => description], like subuser permissions.
     * Settings, API keys, add-ons, SSO rules and roles are never grantable.
     */
    public const PERMISSIONS = [
        'servers' => ['Servers', 'servers', 'Servers on this panel.', [
            'read' => 'View the server list and server details.',
            'create' => 'Create new servers.',
            'update' => 'Change details, build limits, startup, databases and mounts, reinstall and transfer.',
            'suspend' => 'Suspend and unsuspend servers.',
            'delete' => 'Delete servers and their databases.',
            'access' => 'Open other users’ servers: console, files and SFTP.',
        ]],
        'users' => ['Users', 'users', 'Accounts. Administrators can only be changed by a super admin.', [
            'read' => 'View accounts.',
            'create' => 'Create accounts.',
            'update' => 'Change account details and passwords.',
            'delete' => 'Delete accounts.',
        ]],
        'nodes' => ['Nodes', 'nodes', 'Machines that run servers.', [
            'read' => 'View nodes and allocations.',
            'create' => 'Add nodes.',
            'update' => 'Change node settings and add allocations.',
            'delete' => 'Delete nodes and allocations.',
            'token' => 'View the node configuration and reset its secret token. Gives control of the node.',
        ]],
        'locations' => ['Locations', 'locations', 'Node locations.', [
            'read' => 'View locations.', 'create' => 'Add locations.', 'update' => 'Change locations.', 'delete' => 'Delete locations.',
        ]],
        'databases' => ['Database hosts', 'databases', 'Hosts for server databases.', [
            'read' => 'View database hosts.', 'create' => 'Add hosts.', 'update' => 'Change hosts.', 'delete' => 'Delete hosts.',
        ]],
        'nests' => ['Nests and eggs', 'nests', 'Server types. Install scripts run on your nodes.', [
            'read' => 'View and export nests and eggs.',
            'create' => 'Create and import nests, eggs and variables.',
            'update' => 'Change eggs, scripts and variables.',
            'delete' => 'Delete nests, eggs and variables.',
        ]],
        'mounts' => ['Mounts', 'mounts', 'Host folders shared with servers.', [
            'read' => 'View mounts.', 'create' => 'Add mounts.', 'update' => 'Change mounts.', 'delete' => 'Delete mounts.',
        ]],
        'announcements' => ['Announcements', 'smokepane/announcements', 'Panel banners.', [
            'read' => 'View announcements.', 'update' => 'Publish, change and delete announcements.',
        ]],
        'emails' => ['Email Templates', 'smokepane/emails', 'Emails carry password reset links, so grant this only to people you trust fully.', [
            'read' => 'View and preview the email template.', 'update' => 'Change the template and send test emails.',
        ]],
        'splitter' => ['Server Splitter', 'smokepane/splitter', 'Server splitting.', [
            'read' => 'View splitter settings.', 'update' => 'Change settings and assign splits.',
        ]],
        'eggcatalog' => ['Egg Catalog', 'smokepane/eggs', 'Ready-made eggs.', [
            'read' => 'Browse the catalog.', 'create' => 'Install eggs.', 'update' => 'Refresh the catalog.', 'delete' => 'Remove installed eggs.',
        ]],
    ];

    /** Starting points for a new role. */
    public const PRESETS = [
        'Viewer' => [
            'servers.read', 'users.read', 'nodes.read', 'locations.read', 'databases.read', 'nests.read', 'mounts.read', 'splitter.read', 'eggcatalog.read',
        ],
        'Support' => ['servers.read', 'servers.suspend', 'servers.access', 'users.read', 'users.update'],
        'Moderator' => ['servers.read', 'servers.suspend', 'users.read'],
        'Server manager' => [
            'servers.read', 'servers.create', 'servers.update', 'servers.suspend', 'servers.delete', 'servers.access',
            'users.read', 'users.create', 'users.update', 'nodes.read', 'nests.read', 'splitter.read', 'splitter.update',
        ],
        'Node manager' => [
            'servers.read', 'nodes.read', 'nodes.create', 'nodes.update', 'nodes.delete', 'nodes.token',
            'locations.read', 'locations.create', 'locations.update', 'locations.delete',
            'databases.read', 'databases.create', 'databases.update', 'databases.delete',
        ],
    ];

    /** Every grantable permission, such as "servers.create". */
    public static function keys(): array
    {
        $keys = [];
        foreach (self::PERMISSIONS as $group => [, , , $permissions]) {
            foreach (array_keys($permissions) as $permission) {
                $keys[] = "$group.$permission";
            }
        }

        return $keys;
    }

    /** The group that owns an admin path such as "smokepane/eggs", or null for super admin paths. */
    public static function group(string $path): ?string
    {
        foreach (self::PERMISSIONS as $group => [, $prefix]) {
            if ($path === $prefix || str_starts_with($path, "$prefix/")) {
                return $group;
            }
        }

        return null;
    }

    private static function file(): string
    {
        return storage_path('app/smokepane-roles.json');
    }

    public static function config(): array
    {
        if (!file_exists(self::file())) {
            return ['roles' => [], 'users' => []];
        }
        $saved = json_decode((string) file_get_contents(self::file()), true);
        // A damaged file must not turn limited admins into super admins.
        abort_unless(isset($saved['roles'], $saved['users']), 500, 'storage/app/smokepane-roles.json is damaged.');

        return $saved;
    }

    public static function save(array $roles, array $users): void
    {
        File::replace(self::file(), json_encode(['roles' => (object) $roles, 'users' => (object) $users]), 0600);
    }

    /** The user's role, or null for someone who is not limited. A missing role grants nothing. */
    public static function of(User $user): ?array
    {
        $config = self::config();
        $id = $config['users'][$user->id] ?? null;

        return $id === null ? null : ($config['roles'][$id] ?? ['name' => 'No access', 'perms' => []]);
    }

    public static function can(User $user, string $permission): bool
    {
        $role = self::of($user);

        return $role === null || in_array($permission, $role['perms'], true);
    }
}
