<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;

/** The official Pterodactyl egg repositories, cached in storage/ so the page loads and searches fast. */
class EggCatalog
{
    public const SOURCES = [
        'pterodactyl/game-eggs' => 'Games',
        'pterodactyl/application-eggs' => 'Applications',
        'pterodactyl/generic-eggs' => 'Generic',
    ];

    private static function file(): string
    {
        return storage_path('app/smokepane-eggs.json');
    }

    public static function cached(): ?array
    {
        $data = \Pterodactyl\Services\Smokepane\JsonFile::read(self::file());

        return is_array($data) ? $data : null;
    }

    /** Downloads each repository as one archive. The old catalog stays if any download fails. */
    public static function refresh(): array
    {
        set_time_limit(300);
        $eggs = [];
        foreach (self::SOURCES as $repo => $category) {
            $tmp = tempnam(sys_get_temp_dir(), 'spegg');
            try {
                // A commit hash under "eggrefs" in addons.json pins a repository.
                $ref = (string) (\Pterodactyl\Http\Controllers\Admin\SmokepaneController::config()['eggrefs'][$repo] ?? '');
                $ref = preg_match('/^[a-f0-9]{40}$/', $ref) ? $ref : 'refs/heads/main';
                Http::timeout(90)->withOptions(['sink' => $tmp])->get("https://codeload.github.com/$repo/zip/$ref")->throw();
                $zip = new \ZipArchive();
                if ($zip->open($tmp) !== true) {
                    throw new \RuntimeException("Could not open the archive from $repo.");
                }
                for ($i = 0; $i < $zip->numFiles; ++$i) {
                    $path = $zip->getNameIndex($i);
                    if (!preg_match('#/egg-[^/]*\.json$#', $path) || $zip->statIndex($i)['size'] > 524288) {
                        continue;
                    }
                    $raw = $zip->getFromIndex($i);
                    $egg = json_decode((string) $raw, true);
                    if (!is_array($egg) || empty($egg['name']) || !in_array($egg['meta']['version'] ?? '', ['PTDL_v1', 'PTDL_v2'])) {
                        continue;
                    }
                    // Drop the "repo-main/" folder the archive adds.
                    $path = substr($path, strpos($path, '/') + 1);
                    $eggs[sha1("$repo/$path")] = [
                        'name' => (string) $egg['name'],
                        'description' => (string) ($egg['description'] ?? ''),
                        'author' => (string) ($egg['author'] ?? ''),
                        'category' => str_starts_with($path, 'minecraft') ? 'Minecraft' : $category,
                        'source' => "$repo/$path",
                        'raw' => $raw,
                    ];
                }
                $zip->close();
            } finally {
                @unlink($tmp);
            }
        }
        uasort($eggs, fn ($a, $b) => strcasecmp($a['name'], $b['name']));
        $data = ['time' => time(), 'eggs' => $eggs];
        \Pterodactyl\Services\Smokepane\JsonFile::write(self::file(), json_encode($data));

        return $data;
    }
}
