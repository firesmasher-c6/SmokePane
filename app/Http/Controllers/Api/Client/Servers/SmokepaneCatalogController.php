<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Pterodactyl\Services\Smokepane\CurseForge;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneCatalogController extends ClientApiController
{
    public function search(Request $request, Server $server, string $kind): array
    {
        $config = $this->allow($request, $server, $kind);

        $found = CurseForge::get('/mods/search', [
            'gameId' => $config["{$kind}_game"], 'classId' => $config["{$kind}_class"],
            'searchFilter' => mb_substr((string) $request->query('query'), 0, 100),
            'sortField' => $config['sort'], 'sortOrder' => 'desc', 'pageSize' => in_array($kind, ['mods', 'modpacks'], true) ? 50 : 20,
        ]);

        return ['data' => array_map(fn ($m) => [
            'id' => (string) $m['id'], 'title' => $m['name'], 'text' => $m['summary'] ?? '',
            'icon' => $m['logo']['thumbnailUrl'] ?? null, 'downloads' => (int) ($m['downloadCount'] ?? 0),
        ], array_values(array_filter($found, fn ($m) => $this->onServer($kind, $m))))];
    }

    public function files(Request $request, Server $server, string $kind, int $project): array
    {
        $this->check($this->allow($request, $server, $kind), $kind, $project);

        $files = array_filter(CurseForge::get("/mods/$project/files", ['pageSize' => 50]), fn ($f) => match ($kind) {
            'mods' => !$this->clientOnly($f),
            'modpacks' => !empty($f['isServerPack']) || !empty($f['serverPackFileId']),
            default => true,
        });

        return ['data' => array_map(fn ($f) => [
            'id' => $f['id'], 'label' => $f['displayName'] . ($kind === 'mods' && ($loaders = array_intersect($f['gameVersions'] ?? [], ['Fabric', 'Forge', 'NeoForge', 'Quilt'])) ? ' (' . implode(', ', $loaders) . ')' : ''), 'name' => $f['fileName'],
            'games' => array_values(array_filter($f['gameVersions'] ?? [], fn ($v) => preg_match('/^\d/', $v))) ?: ['Any'],
            'serverPack' => !empty($f['isServerPack']) ? $f['id'] : ($f['serverPackFileId'] ?? null),
        ], array_values($files))];
    }

    public function download(Request $request, Server $server, string $kind, int $project, int $file): array
    {
        $this->check($this->allow($request, $server, $kind), $kind, $project);
        $found = CurseForge::get("/mods/$project/files/$file");
        abort_if(empty($found['downloadUrl']), 422, 'The author does not allow this file to be downloaded by other apps. Get it from CurseForge.');

        return ['url' => CurseForge::resolve($found['downloadUrl']), 'name' => basename($found['fileName'])];
    }

    public function spigot(Request $request, Server $server, int $resource): array
    {
        $this->feature($request, $server, 'plugins');
        abort_unless(SmokepaneController::config()['spigot'], 404);

        return ['url' => CurseForge::resolve("https://api.spiget.org/v2/resources/$resource/download")];
    }

    /** CurseForge cannot search by side, so results are judged by their latest files. */
    private function onServer(string $kind, array $project): bool
    {
        $files = $project['latestFiles'] ?? [];

        return match ($kind) {
            'mods' => !$files || count(array_filter($files, fn ($f) => !$this->clientOnly($f))) > 0,
            'modpacks' => count(array_filter($files, fn ($f) => !empty($f['isServerPack']) || !empty($f['serverPackFileId']))) > 0,
            default => true,
        };
    }

    /** Tagged for the client and not the server. Untagged files are not known to be client-only. */
    private function clientOnly(array $file): bool
    {
        $tags = $file['gameVersions'] ?? [];

        return in_array('Client', $tags, true) && !in_array('Server', $tags, true);
    }

    /** The installer must be on, assigned to this egg, and the user able to add files. */
    private function feature(Request $request, Server $server, string $kind): void
    {
        abort_unless($request->user()->can(Permission::ACTION_FILE_CREATE, $server), 403);
        $target = SmokepaneController::targets()[$kind];
        abort_unless(
            SmokepaneController::config()[$kind]
                && (in_array((int) $server->nest_id, $target['nests'], true) || in_array((int) $server->egg_id, $target['eggs'], true)),
            404
        );
    }

    private function allow(Request $request, Server $server, string $kind): array
    {
        $this->feature($request, $server, $kind);
        $config = CurseForge::config();
        abort_if($config['key'] === '', 404, 'CurseForge is not set up.');

        return $config;
    }

    /** Keeps the panel's API key from being used for other games or categories. */
    private function check(array $config, string $kind, int $project): void
    {
        $found = CurseForge::get("/mods/$project");
        abort_unless(
            (int) ($found['gameId'] ?? 0) === (int) $config["{$kind}_game"] && (int) ($found['classId'] ?? 0) === (int) $config["{$kind}_class"],
            404
        );
    }
}
