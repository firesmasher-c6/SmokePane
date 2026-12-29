<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Services\Smokepane\SplitService;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneSplitController extends ClientApiController
{
    public function __construct(private SplitService $splits)
    {
        parent::__construct();
    }

    private function authorizeOwner(Request $request, Server $server): void
    {
        abort_unless(SplitService::settings()['enabled'], 404);
        abort_unless($request->user()->id === $server->owner_id || $request->user()->root_admin, 403);
    }

    private function child(Server $server, string $uuid): Server
    {
        return Server::query()->where('uuid', $uuid)
            ->whereIn('id', DB::table('smokepane_splits')->where('parent_id', $server->id)->pluck('server_id'))
            ->firstOrFail();
    }

    private function values(Server $server): array
    {
        $out = [];
        foreach (SplitService::RESOURCES as $key => $column) {
            $out[$key] = (int) $server->$column;
        }

        return $out;
    }

    public function index(Request $request, Server $server): array
    {
        $this->authorizeOwner($request, $server);
        $floor = [];
        foreach (array_keys(SplitService::RESOURCES) as $key) {
            $floor[$key] = SplitService::floor($server, $key);
        }

        $main = $this->values($server);
        $main['allocations'] = SplitService::extraPorts($server)->count();
        $floor['allocations'] = (int) SplitService::settings()['allocations'];

        return [
            'is_split' => (bool) SplitService::parentOf($server),
            'limit' => SplitService::limit($server),
            'main' => $main,
            'floor' => $floor,
            'minimum' => array_intersect_key(SplitService::settings(), SplitService::RESOURCES),
            'eggs' => SplitService::eggs($server)->map(fn ($egg) => ['id' => $egg->id, 'name' => $egg->name])->values(),
            'splits' => SplitService::children($server)->map(fn (Server $child) => [
                'uuid' => $child->uuid, 'id' => $child->uuidShort, 'name' => $child->name, 'resources' => $this->values($child),
            ])->values(),
        ];
    }

    private function input(Request $request, bool $creating): array
    {
        $rules = ['name' => 'required|string|min:1|max:191'];
        foreach (array_keys(SplitService::RESOURCES) as $key) {
            $rules[$key] = 'required|integer|min:' . (in_array($key, ['memory', 'cpu', 'disk']) ? 1 : 0) . '|max:100000000';
        }

        return $request->validate($rules + ($creating ? ['egg_id' => 'required|integer'] : []));
    }

    public function store(Request $request, Server $server): array
    {
        $this->authorizeOwner($request, $server);
        $child = $this->splits->create($server, $this->input($request, true));

        return ['uuid' => $child->uuid];
    }

    public function update(Request $request, Server $server, string $split)
    {
        $this->authorizeOwner($request, $server);
        $this->splits->update($server, $this->child($server, $split), $this->input($request, false));

        return response()->noContent();
    }

    public function delete(Request $request, Server $server, string $split)
    {
        $this->authorizeOwner($request, $server);
        $this->splits->destroy($server, $this->child($server, $split));

        return response()->noContent();
    }
}
