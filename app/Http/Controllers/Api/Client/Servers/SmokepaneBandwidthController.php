<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneBandwidthController extends ClientApiController
{
    public function index(Request $request, Server $server): array
    {
        return ['data' => DB::table('smokepane_bandwidth')->where('server_id', $server->id)
            ->where('hour', '>=', time() - 30 * 86400)->orderBy('hour')->get(['hour', 'rx', 'tx'])];
    }
}
