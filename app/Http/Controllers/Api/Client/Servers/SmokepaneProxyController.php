<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Pterodactyl\Services\Smokepane\ReverseProxy;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneProxyController extends ClientApiController
{
    private const DOMAIN = '/^(?=.{4,190}$)([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z][a-z0-9-]{0,61}[a-z0-9]\z/';

    public function index(Request $request, Server $server): array
    {
        abort_unless($request->user()->can(Permission::ACTION_ALLOCATION_READ, $server), 403);
        $config = ReverseProxy::config();
        $status = ReverseProxy::refresh($server);

        return [
            'available' => ReverseProxy::available($server),
            'limit' => ReverseProxy::limit($server),
            'tunnels' => $config['tunnels'],
            'zones' => array_keys($config['zones']),
            'targets' => ReverseProxy::targets($server),
            'data' => array_map(fn ($p) => array_merge((array) $p, $status[$p->id] ?? []), ReverseProxy::forServer($server)),
        ];
    }

    public function store(Request $request, Server $server): array
    {
        abort_unless($request->user()->can(Permission::ACTION_ALLOCATION_CREATE, $server), 403);
        $request->merge(['domain' => strtolower(trim((string) $request->input('domain')))]);
        $data = $request->validate([
            'domain' => ['exclude_if:ssl,tunnel', 'required', 'string', 'regex:' . self::DOMAIN],
            'allocation' => 'required|integer',
            'ssl' => 'required|in:none,letsencrypt,custom,tunnel',
            'cert' => 'nullable|required_if:ssl,custom|string|max:20000',
            'key' => 'nullable|required_if:ssl,custom|string|max:10000',
        ]);
        ReverseProxy::create($server, $data['domain'] ?? '', (int) $data['allocation'], $data['ssl'], $data['cert'] ?? null, $data['key'] ?? null);

        return $this->index($request, $server);
    }

    public function renew(Request $request, Server $server, int $proxy): array
    {
        abort_unless($request->user()->can(Permission::ACTION_ALLOCATION_CREATE, $server), 403);
        ReverseProxy::renew($server, $proxy);

        return $this->index($request, $server);
    }

    public function delete(Request $request, Server $server, int $proxy): array
    {
        abort_unless($request->user()->can(Permission::ACTION_ALLOCATION_DELETE, $server), 403);
        ReverseProxy::delete($server, $proxy);

        return $this->index($request, $server);
    }
}
