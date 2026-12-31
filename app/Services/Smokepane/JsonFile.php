<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\File;

/** Settings files: read once per change, and replaced whole so a crash never leaves half a file. */
class JsonFile
{
    private static array $cache = [];

    public static function read(string $path): ?array
    {
        clearstatcache(true, $path);
        if (!is_readable($path)) {
            return null;
        }
        $stamp = filemtime($path) . ':' . filesize($path);
        if ((self::$cache[$path][0] ?? null) !== $stamp) {
            $data = json_decode((string) file_get_contents($path), true);
            self::$cache[$path] = [$stamp, is_array($data) ? $data : null];
        }

        return self::$cache[$path][1];
    }

    public static function write(string $path, string $contents, int $mode = 0644): void
    {
        File::replace($path, $contents, $mode);
        unset(self::$cache[$path]);
    }
}
