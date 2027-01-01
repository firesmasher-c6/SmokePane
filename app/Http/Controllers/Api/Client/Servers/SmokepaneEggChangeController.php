<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Pterodactyl\Models\Egg;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Smokepane\EggImages;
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
                ? Egg::query()->where('nest_id', $server->nest_id)->orderBy('name')->get()->map(fn (Egg $egg) => [
                    'id' => $egg->id,
                    'name' => $egg->name,
                    'description' => $egg->description,
                    'images' => self::images($egg),
                ])->all()
                : [],
        ];
    }

    /** Artwork for the server's own egg, open to anyone who can see the server. */
    public function icon(Request $request, Server $server): array
    {
        return ['images' => self::images($server->egg)];
    }

    /** Name fragment => GitHub organisation whose avatar is the project's logo. First match wins. */
    private const LOGOS = [
        'neoforge' => 'neoforged', 'forge' => 'MinecraftForge', 'folia' => 'PaperMC', 'waterfall' => 'PaperMC',
        'paper' => 'PaperMC', 'velocity' => 'PaperMC', 'purpur' => 'PurpurMC', 'fabric' => 'FabricMC', 'quilt' => 'QuiltMC',
        'bungee' => 'SpigotMC', 'spigot' => 'SpigotMC', 'canvas' => 'CraftCanvasMC', 'leaves' => 'LeavesMC',
        'leaf' => 'Winds-Studio', 'divine' => 'BX-Team', 'pufferfish' => 'pufferfish-gg', 'mohist' => 'MohistMC',
        'arclight' => 'IzzelAliz', 'sponge' => 'SpongePowered', 'glowstone' => 'GlowstoneMC',
    ];

    /** Image addresses for an egg, best first. Eggs have no artwork of their own. */
    private static function images(Egg $egg): array
    {
        $name = strtolower($egg->name);
        $urls = [];
        foreach (self::LOGOS as $fragment => $org) {
            if (str_contains($name, $fragment)) {
                $urls[] = "https://github.com/$org.png?size=96";
                break;
            }
        }
        if (!$urls && preg_match('/vanilla|minecraft|bedrock/', $name)) {
            $urls[] = 'https://cdn.jsdelivr.net/gh/selfhst/icons/svg/minecraft.svg';
        }
        // An egg imported from an official repository says which folder it came from.
        $source = preg_match('#(pterodactyl/[a-z-]+-eggs)/(?:refs/heads/)?[^/]+/(.+\.json)#', (string) $egg->update_url, $match)
            ? "$match[1]/$match[2]"
            : 'local/' . trim(preg_replace('/[^a-z0-9]+/', '-', $name), '-') . '/egg.json';

        return array_merge($urls, EggImages::for($source));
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
