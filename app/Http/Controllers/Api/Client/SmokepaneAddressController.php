<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Smokepane\Subdomains;

/** Subdomain addresses of the signed-in user's visible servers. */
class SmokepaneAddressController extends ClientApiController
{
    public function index(Request $request): array
    {
        $user = $request->user();
        $ids = $user->root_admin
            ? Server::query()->pluck('id')->all()
            : $user->accessibleServers()->pluck('servers.id')->all();

        return ['addresses' => (object) Subdomains::addresses($ids)];
    }
}
