<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/** Which of the signed-in user's visible servers are splits of another visible server. */
class SmokepaneSplitMapController extends ClientApiController
{
    public function index(Request $request): array
    {
        $ids = $request->user()->accessibleServers()->pluck('servers.id')->all();

        $map = DB::table('smokepane_splits')
            ->join('servers as child', 'child.id', '=', 'smokepane_splits.server_id')
            ->join('servers as parent', 'parent.id', '=', 'smokepane_splits.parent_id')
            ->whereIn('child.id', $ids)
            ->whereIn('parent.id', $ids)
            ->select('parent.uuid as parent_uuid', 'child.uuid as child_uuid')
            ->pluck('parent_uuid', 'child_uuid');

        return ['splits' => (object) $map->all()];
    }
}
