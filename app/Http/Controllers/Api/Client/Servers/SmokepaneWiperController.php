<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Services\Smokepane\Wiper;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneWiperController extends ClientApiController
{
    private const MAX = 5;

    public function index(Request $request, Server $server): array
    {
        $this->allow($request, $server, [Permission::ACTION_SCHEDULE_READ]);

        return [
            'max' => self::MAX,
            'data' => DB::table('smokepane_wipes')->where('server_id', $server->id)->orderBy('id')->get()
                ->map(fn ($w) => array_merge((array) $w, ['actions' => json_decode($w->actions, true), 'enabled' => (bool) $w->enabled]))
                ->all(),
        ];
    }

    public function store(Request $request, Server $server): array
    {
        abort_if(DB::table('smokepane_wipes')->where('server_id', $server->id)->count() >= self::MAX, 422, 'This server has the most wipe schedules allowed.');
        DB::table('smokepane_wipes')->insert($this->data($request, $server) + ['server_id' => $server->id]);

        return [];
    }

    public function update(Request $request, Server $server, int $wipe): array
    {
        $row = $this->find($server, $wipe);
        abort_if($row->step, 409, 'This wipe is running.');
        DB::table('smokepane_wipes')->where('id', $row->id)->update($this->data($request, $server));

        return [];
    }

    public function run(Request $request, Server $server, int $wipe, Wiper $wiper): array
    {
        $row = $this->find($server, $wipe);
        abort_if($row->step, 409, 'This wipe is already running.');
        abort_if($server->status !== null || \Pterodactyl\Services\Smokepane\WipeLock::locked($server), 409, 'The server is busy.');
        $this->allow($request, $server, Wiper::needs(json_decode($row->actions, true)));
        $wiper->advance($row);

        return [];
    }

    public function delete(Request $request, Server $server, int $wipe): array
    {
        $this->allow($request, $server, [Permission::ACTION_SCHEDULE_DELETE]);
        DB::table('smokepane_wipes')->where('id', $this->find($server, $wipe)->id)->delete();

        return [];
    }

    private function find(Server $server, int $id): object
    {
        $row = DB::table('smokepane_wipes')->where('server_id', $server->id)->where('id', $id)->first();
        abort_if(!$row, 404);

        return $row;
    }

    private function allow(Request $request, Server $server, array $permissions): void
    {
        abort_unless(SmokepaneController::config()['wiper'], 403);
        foreach ($permissions as $permission) {
            abort_unless($request->user()->can($permission, $server), 403, 'You do not have permission for one of these actions.');
        }
    }

    /** A schedule can only do what its author could do by hand. */


    private function data(Request $request, Server $server): array
    {
        $data = $request->validate([
            'name' => 'required|string|max:60',
            'frequency' => 'required|in:once,daily,weekly,monthly',
            'next_run_at' => 'required|integer|min:' . time(),
            'enabled' => 'required|boolean',
            'actions.wipe' => 'required|boolean',
            'actions.configs' => 'required|boolean',
            'actions.backup' => 'required|boolean',
            'actions.reinstall' => 'required|boolean',
            'actions.start' => 'required|boolean',
            'actions.keep' => 'present|array|max:50',
            'actions.keep.*' => ['string', 'max:191', 'regex:~^[^/\\\\]+$~'],
            'actions.version' => 'nullable|array',
            'actions.version.url' => ['required_with:actions.version', 'max:500', 'regex:~^https?://\S+$~i'],
            'actions.version.file' => ['required_with:actions.version', 'max:100', 'regex:~^[\w.-]+\.jar$~'],
            'actions.version.label' => 'required_with:actions.version|string|max:100',
        ], [
            'actions.keep.*.regex' => 'Keep only takes names in the server\'s main folder, such as plugins, not plugins/Essentials.',
        ]);
        $actions = $data['actions'] + ['version' => null];
        if ($actions['version']) {
            $problem = \Pterodactyl\Http\Middleware\SmokepaneSafePull::problem($actions['version']['url']);
            abort_if($problem !== null, 422, (string) $problem);
        }
        abort_if(!$actions['wipe'] && !$actions['configs'] && !$actions['reinstall'] && !$actions['version'], 422, 'Choose at least one thing to reset.');
        $this->allow($request, $server, Wiper::needs($actions));

        return [
            'name' => $data['name'], 'frequency' => $data['frequency'], 'next_run_at' => $data['next_run_at'],
            'enabled' => $data['enabled'], 'actions' => json_encode($actions),
            'user_id' => $request->user()->id,
        ];
    }
}
