<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Pterodactyl\Services\Smokepane\Subdomains;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneSubdomainController extends ClientApiController
{
    private function guard(Request $request, Server $server, string $permission): void
    {
        abort_unless(Subdomains::config()['enabled'], 404);
        abort_unless($request->user()->can($permission, $server), 403);
    }

    public function index(Request $request, Server $server): array
    {
        $this->guard($request, $server, Permission::ACTION_ALLOCATION_READ);
        $config = Subdomains::config();

        return [
            'ready' => Subdomains::active(),
            'limit' => Subdomains::limit($server),
            'domains' => array_keys($config['domains']),
            'port' => $server->allocation->port,
            'records' => Subdomains::forServer($server),
        ];
    }

    public function store(Request $request, Server $server)
    {
        $this->guard($request, $server, Permission::ACTION_ALLOCATION_CREATE);
        $data = $request->validate([
            'name' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,30}[a-z0-9]$/'],
            'domain' => 'required|string|max:191',
        ]);
        Subdomains::create($server, $data['name'], $data['domain']);

        return response()->noContent();
    }

    public function delete(Request $request, Server $server, string $subdomain)
    {
        $this->guard($request, $server, Permission::ACTION_ALLOCATION_DELETE);
        Subdomains::delete($server, (int) $subdomain);

        return response()->noContent();
    }
}
