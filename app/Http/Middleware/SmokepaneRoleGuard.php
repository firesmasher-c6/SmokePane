<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Routing\Route;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Subuser;
use Pterodactyl\Services\Smokepane\Roles;
use Pterodactyl\Services\Smokepane\SplitService;
use Pterodactyl\Http\Middleware\Api\Client\Server\AuthenticateServerAccess;

class SmokepaneRoleGuard
{
    /** Puts the guard on a route, ahead of the server access check when the route has one. */
    public static function attach(Route $route, string $area): void
    {
        $action = $route->getAction();
        $list = (array) ($action['middleware'] ?? []);
        $at = array_search(AuthenticateServerAccess::class, $list, true);
        array_splice($list, $at === false ? count($list) : $at, 0, [self::class . ':' . $area]);
        $action['middleware'] = $list;
        $route->setAction($action);
    }

    public function handle(Request $request, Closure $next, string $area): mixed
    {
        if ($area === 'sftp') {
            return $this->sftp($next($request));
        }
        if ($area === 'application' && $request->isMethod('PATCH') && str_ends_with($request->path(), '/build')) {
            $this->keepSplits($request);
        }
        $user = $request->user();
        if (!$user || !$user->root_admin || ($role = Roles::of($user)) === null) {
            return $next($request);
        }
        if ($area === 'application') {
            abort(403, 'Your admin role cannot use the Application API.');
        }
        if ($area === 'client') {
            if (!in_array('servers.access', $role['perms'], true)) {
                // In memory only: syncing the original stops a later save() from demoting the account.
                $user->root_admin = false;
                $user->syncOriginalAttribute('root_admin');
            }

            return $next($request);
        }
        $this->admin($request, $user, $role);

        return $next($request);
    }

    /**
     * Billing systems such as Paymenter send the whole plan when a service changes. Part of that plan
     * may already be in splits, so take their share off before the main server is updated.
     */
    private function keepSplits(Request $request): void
    {
        $server = $request->route('server');
        if (!$server instanceof Server) {
            return;
        }
        $splits = SplitService::children($server);
        if ($splits->isEmpty()) {
            return;
        }
        foreach (SplitService::RESOURCES as $key => $column) {
            $countable = in_array($key, ['databases', 'allocations', 'backups'], true);
            // A split's address port also came out of the main server's limit.
            $held = (int) $splits->sum($column) + ($key === 'allocations' ? $splits->count() : 0);
            $names = $countable ? ["feature_limits.$key"] : [$key, "limits.$key"];
            foreach ($names as $name) {
                if (!$request->filled($name)) {
                    continue;
                }
                $plan = (int) $request->input($name);
                // Zero means unlimited for memory, CPU and disk.
                if (!$countable && $plan === 0) {
                    continue;
                }
                $left = $plan - $held;
                abort_if(!$countable && $left < (int) SplitService::settings()[$key], 422, "This plan has too little $key for the server's splits. Delete a split first.");
                $input = $request->input();
                data_set($input, $name, max(0, $left));
                $request->merge($input);
            }
        }
    }

    private function admin(Request $request, User $user, array $role): void
    {
        $path = trim($request->path(), '/');
        $path = trim(substr($path, strpos($path, 'admin') + 5), '/');
        if ($path === '') {
            return;
        }
        $parts = explode('/', $path);
        $group = Roles::group($path);

        // The owner search on the new server form.
        if ($path === 'users/accounts.json' && (Roles::can($user, 'servers.create') || Roles::can($user, 'servers.update'))) {
            return;
        }
        abort_if($group === null, 403, 'Only a super admin can do this.');

        $need = $this->action($request, $parts, $group);
        abort_unless(Roles::can($user, "$group.read") && Roles::can($user, "$group.$need"), 403, 'Your admin role does not allow this.');

        if ($request->isMethodSafe()) {
            return;
        }
        if ($group === 'users') {
            $target = $request->route('user');
            if ($target !== null && !$target instanceof User) {
                $target = User::query()->find($target);
            }
            abort_if($target?->root_admin || $request->boolean('root_admin'), 403, 'Only a super admin can create or change administrators.');
            if ($target instanceof User && !$request->isMethod('DELETE') && !Roles::can($user, 'servers.access')) {
                $email = $request->input('email');
                abort_if($request->filled('password') || ($email !== null && strcasecmp($email, $target->email) !== 0), 403, 'Your admin role cannot change sign-in details.');
            }
        }
        if (!Roles::can($user, 'servers.access')) {
            abort_if((int) $request->input('owner_id') === $user->id, 403, 'Your admin role cannot give you other servers.');
        }
    }

    /** Which permission in the group a request needs. */
    private function action(Request $request, array $parts, string $group): string
    {
        // These reveal or reset the node's secret token.
        if ($group === 'nodes' && (in_array('configuration', $parts, true) || in_array('token', $parts, true))) {
            return 'token';
        }
        if ($request->isMethodSafe()) {
            return 'read';
        }
        if ($group === 'servers' && in_array('suspension', $parts, true)) {
            return 'suspend';
        }
        // Some stock forms delete through PATCH with an "action" field.
        if ($request->isMethod('DELETE') || array_intersect($parts, ['delete', 'remove']) || $request->input('action') === 'delete') {
            return 'delete';
        }
        $collection = count($parts) === ($parts[0] === 'smokepane' ? 2 : 1);
        if ($request->isMethod('POST') && !in_array($group, ['splitter', 'announcements', 'emails'], true) && ($collection || array_intersect($parts, ['new', 'import']))) {
            return 'create';
        }

        return 'update';
    }

    private function sftp(mixed $response): mixed
    {
        if (!$response->isSuccessful()) {
            return $response;
        }
        $data = json_decode($response->getContent(), true);
        $user = User::query()->where('uuid', $data['user'] ?? '')->first();
        $server = Server::query()->where('uuid', $data['server'] ?? '')->first();
        $role = $user?->root_admin ? Roles::of($user) : null;
        if ($role === null || in_array('servers.access', $role['perms'], true) || $server?->owner_id === $user->id) {
            return $response;
        }
        $subuser = Subuser::query()->where('user_id', $user->id)->where('server_id', $server?->id)->first();
        abort_unless($subuser && in_array('file.sftp', $subuser->permissions, true), 403, 'You do not have access to this server.');
        // Replace the full admin permissions with what was actually shared.
        $data['permissions'] = \Pterodactyl\Services\Smokepane\WipeLock::locked($server) ? ['websocket.connect'] : $subuser->permissions;

        return response()->json($data);
    }
}
