<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

class CurseForge
{
    public const SORTS = [2 => 'Popularity', 6 => 'Total downloads', 3 => 'Last updated'];

    private const DEFAULTS = [
        'key' => '', 'sort' => 2,
        'plugins_game' => 432, 'plugins_class' => 5,
        'mods_game' => 432, 'mods_class' => 6,
        'modpacks_game' => 432, 'modpacks_class' => 4471,
        'addons_game' => 78022, 'addons_class' => 4984,
    ];

    private static function file(): string
    {
        return storage_path('app/smokepane-curseforge.json');
    }

    public static function config(): array
    {
        $saved = JsonFile::read(self::file());

        return array_merge(self::DEFAULTS, is_array($saved) ? $saved : []);
    }

    /** The key is kept out of the public add-on settings. An empty key field keeps the saved one. */
    public static function save(array $input, bool $forget): bool
    {
        $config = self::config();
        foreach (self::DEFAULTS as $name => $default) {
            if ($name !== 'key' && !empty($input[$name])) {
                $config[$name] = (int) $input[$name];
            }
        }
        $config['key'] = $forget ? '' : (trim((string) ($input['key'] ?? '')) ?: $config['key']);
        File::replace(self::file(), json_encode($config), 0600);

        return $config['key'] !== '';
    }

    public static function get(string $path, array $query = []): array
    {
        $response = Http::withHeaders(['x-api-key' => self::config()['key'], 'Accept' => 'application/json'])
            ->timeout(15)->get('https://api.curseforge.com/v1' . $path, $query);
        abort_unless($response->successful(), 502, 'CurseForge returned HTTP ' . $response->status() . '. Check the API key in Admin > Add-ons.');

        return (array) $response->json('data');
    }

    /** The node may not follow redirects, so hand it the final address. Only known download hosts are visited. */
    public static function resolve(string $url): string
    {
        for ($i = 0; $i < 5; $i++) {
            if (!preg_match('~^https://([a-z0-9-]+\.)*(forgecdn\.net|spiget\.org)/~i', $url)) {
                break;
            }
            $next = Http::withOptions(['allow_redirects' => false])->timeout(15)->head($url)->header('Location');
            if (!str_starts_with($next, 'https://')) {
                break;
            }
            $url = $next;
        }

        return $url;
    }
}
