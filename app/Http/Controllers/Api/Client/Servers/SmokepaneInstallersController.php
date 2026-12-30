<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneInstallersController extends ClientApiController
{
    /** Which installers the admin assigned to this server's egg. */
    public function index(Request $request, Server $server): array
    {
        return array_map(
            fn ($t) => in_array((int) $server->nest_id, $t['nests'], true) || in_array((int) $server->egg_id, $t['eggs'], true),
            SmokepaneController::targets()
        );
    }
}
