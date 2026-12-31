<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Models\Egg;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Models\ServerVariable;
use Illuminate\Support\Facades\Validator;
use Pterodactyl\Services\Servers\ReinstallServerService;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

/** Lets a server move to another egg of the same nest. The nest never changes. */
class SmokepaneEggChangeController extends ClientApiController
{
    public function index(Request $request, Server $server): array
    {
        $enabled = $this->allowed($request, $server);

        return [
            'enabled' => $enabled,
            'current' => $server->egg_id,
            'eggs' => $enabled
                ? Egg::query()->where('nest_id', $server->nest_id)->orderBy('name')->get(['id', 'name', 'description'])->toArray()
                : [],
        ];
    }

    public function update(Request $request, Server $server, ReinstallServerService $reinstaller): array
    {
        abort_unless($this->allowed($request, $server), 403);
        $data = $request->validate(['egg' => 'required|integer', 'reinstall' => 'required|boolean']);
        $egg = Egg::query()->where('nest_id', $server->nest_id)->findOrFail($data['egg']);
        abort_if($egg->id === $server->egg_id, 422, 'The server already uses this egg.');

        $images = array_values((array) $egg->docker_images);
        $startup = $egg->startup ?: optional($egg->configFrom)->startup;
        abort_if(!$images || !$startup, 422, 'This egg is missing a Docker image or startup command. Ask an administrator.');

        DB::transaction(function () use ($server, $egg, $images, $startup) {
            // Values carry over between eggs that share a variable name, when the new rules accept them.
            $old = DB::table('server_variables')
                ->join('egg_variables', 'egg_variables.id', '=', 'server_variables.variable_id')
                ->where('server_variables.server_id', $server->id)
                ->pluck('server_variables.variable_value', 'egg_variables.env_variable');
            ServerVariable::query()->where('server_id', $server->id)->delete();

            foreach (DB::table('egg_variables')->where('egg_id', $egg->id)->get() as $variable) {
                $value = (string) $variable->default_value;
                // A locked variable always takes the new egg's default: who set the old value is not recorded.
                $previous = $variable->user_editable ? ($old[$variable->env_variable] ?? null) : null;
                if ($previous !== null
                    && Validator::make(['value' => $previous], ['value' => $variable->rules])->passes()) {
                    $value = $previous;
                }
                ServerVariable::query()->create(['server_id' => $server->id, 'variable_id' => $variable->id, 'variable_value' => $value]);
            }

            $server->forceFill(['egg_id' => $egg->id, 'startup' => $startup, 'image' => $images[0]])->save();
        });

        if ($data['reinstall']) {
            $reinstaller->handle($server->refresh());
        }

        return ['current' => $egg->id];
    }

    private function allowed(Request $request, Server $server): bool
    {
        return (bool) SmokepaneController::config()['eggchange']
            && $request->user()->can(Permission::ACTION_SETTINGS_REINSTALL, $server)
            && $request->user()->can(Permission::ACTION_STARTUP_UPDATE, $server);
    }
}
