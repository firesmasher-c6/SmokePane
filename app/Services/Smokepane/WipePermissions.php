<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Servers\GetUserPermissionsService;

/** While a wipe runs, console and SFTP logins can only watch. */
class WipePermissions extends GetUserPermissionsService
{
    public function handle(Server $server, User $user): array
    {
        $permissions = parent::handle($server, $user);
        // Only logins to the console and SFTP. The panel pages also read this list, and would hide themselves.
        if (!$permissions || !request()->is('api/client/servers/*/websocket', 'api/remote/sftp/*') || !WipeLock::locked($server)) {
            return $permissions;
        }

        $keep = array_filter($permissions, fn ($p) => str_starts_with($p, 'admin.websocket.'));

        return array_merge(['websocket.connect'], array_values($keep));
    }
}
