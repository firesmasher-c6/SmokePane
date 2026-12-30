<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneStartupController extends ClientApiController
{
    public function index(Request $request, Server $server): array
    {
        abort_unless($request->user()->can(Permission::ACTION_STARTUP_READ, $server), 403);

        return [
            'enabled' => SmokepaneController::startupAllowed($server)
                && $request->user()->can(Permission::ACTION_STARTUP_UPDATE, $server),
            'command' => $server->startup,
            'default' => $server->egg->startup,
        ];
    }

    public function update(Request $request, Server $server): array
    {
        abort_unless(SmokepaneController::startupAllowed($server), 404);
        abort_unless($request->user()->can(Permission::ACTION_STARTUP_UPDATE, $server), 403);
        $data = $request->validate(['command' => ['required', 'string', 'max:2048', 'regex:/^[^\r\n]+$/']]);

        // Both Wings and Orbital read this again on the next start.
        $server->forceFill(['startup' => $data['command']])->save();

        return $this->index($request, $server);
    }
}
