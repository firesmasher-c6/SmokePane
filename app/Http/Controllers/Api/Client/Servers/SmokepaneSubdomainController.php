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
            'custom' => $config['custom'] || $request->user()->root_admin,
            'allocations' => $server->allocations()->get()->map(fn ($a) => [
                'id' => $a->id,
                'label' => ($a->ip_alias ?: $a->ip) . ":$a->port",
                'primary' => $a->id === $server->allocation_id,
            ])->sortByDesc('primary')->values()->all(),
            'records' => Subdomains::forServer($server),
        ];
    }

    public function store(Request $request, Server $server)
    {
        $this->guard($request, $server, Permission::ACTION_ALLOCATION_CREATE);
        $data = $request->validate([
            'name' => ['required', 'string', 'regex:/^[a-z0-9][a-z0-9-]{1,30}[a-z0-9]$/'],
            'domain' => 'required|string|max:191',
            'allocation' => 'nullable|integer',
            // A public IPv4 address or a hostname with a real top-level domain.
            'target' => ['nullable', 'string', 'max:191', function ($attribute, $value, $fail) {
                $ip = filter_var($value, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
                if (!$ip && !preg_match('/^([a-z0-9]([a-z0-9-]{0,61}[a-z0-9])?\.)+[a-z]{2,63}$/', $value)) {
                    $fail('Enter a public IPv4 address or a hostname.');
                }
            }],
            'port' => 'nullable|required_with:target|integer|between:1,65535',
        ]);
        $target = $data['target'] ?? null;
        abort_if($target && !Subdomains::config()['custom'] && !$request->user()->root_admin, 403);
        Subdomains::create(
            $server,
            $data['name'],
            $data['domain'],
            isset($data['allocation']) ? (int) $data['allocation'] : null,
            $target,
            $target ? (int) $data['port'] : null
        );

        return response()->noContent();
    }

    public function delete(Request $request, Server $server, string $subdomain)
    {
        $this->guard($request, $server, Permission::ACTION_ALLOCATION_DELETE);
        Subdomains::delete($server, (int) $subdomain);

        return response()->noContent();
    }
}
