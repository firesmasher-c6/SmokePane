<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneDotEnvController extends ClientApiController
{
    public function index(Request $request, Server $server): array
    {
        return [
            'owner' => $request->user()->id === $server->owner_id,
            'revealed' => Cache::has($this->key($request, $server)),
        ];
    }

    public function update(Request $request, Server $server): array
    {
        abort_unless($request->user()->id === $server->owner_id, 403, 'Only the server owner can unmask these.');
        $request->boolean('reveal')
            ? Cache::put($this->key($request, $server), true, 300)
            : Cache::forget($this->key($request, $server));

        return $this->index($request, $server);
    }

    private function key(Request $request, Server $server): string
    {
        return "smokepane-reveal:{$request->user()->id}:$server->id";
    }
}
