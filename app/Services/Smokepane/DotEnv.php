<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;

/** Reading, masking and loading of .env files. */
class DotEnv
{
    public const MASK = '********';

    /** Optional "#" and "export", the name, then a quoted (possibly multi-line) or bare value. */
    private const LINE = '/^([ \t]*(?:#[ \t]*)?(?:export[ \t]+)?([A-Za-z_][A-Za-z0-9_.\-]*)[ \t]*[=:][ \t]*)("(?:\\\\.|[^"\\\\])*"[^\r\n]*|\'[^\']*\'[^\r\n]*|[^\r\n]*)/m';

    public static function is(string $path): bool
    {
        return (bool) preg_match('/(^\.env(\..*)?|\.env)$/i', basename(self::clean($path)));
    }

    /** Resolves ".", ".." and extra slashes the way Wings does, so "/.env/." is still seen as .env. */
    public static function clean(string $path): string
    {
        $parts = [];
        foreach (explode('/', str_replace('\\', '/', $path)) as $part) {
            if ($part === '..') {
                array_pop($parts);
            } elseif ($part !== '' && $part !== '.') {
                $parts[] = $part;
            }
        }

        return implode('/', $parts);
    }

    public static function mask(string $content): string
    {
        return preg_replace_callback(self::LINE, fn ($m) => $m[1] . (trim($m[3]) === '' ? $m[3] : self::MASK), $content) ?? '';
    }

    /** Puts the stored value back wherever a saved file still holds the mask. */
    public static function restore(string $content, string $original): string
    {
        preg_match_all(self::LINE, $original, $found, PREG_SET_ORDER);
        $values = [];
        foreach ($found as $m) {
            $values[$m[2]][] = $m[3];
        }

        return preg_replace_callback(self::LINE, function ($m) use (&$values) {
            $old = isset($values[$m[2]]) ? array_shift($values[$m[2]]) : null;

            return $m[1] . (trim($m[3]) === self::MASK && $old !== null ? $old : $m[3]);
        }, $content) ?? $content;
    }

    public static function cacheKey(Server $server): string
    {
        return "smokepane-dotenv:$server->id";
    }

    /** Variables from the server's /.env. The last good read is used while the daemon cannot answer. */
    public static function load(Server $server): array
    {
        $key = self::cacheKey($server);
        if (!Cache::has("$key:fresh")) {
            Cache::put("$key:fresh", true, 10);
            try {
                $content = app(DaemonFileRepository::class)->setServer($server)->getContent('/.env', 65536);
                Cache::forever($key, Crypt::encryptString($content));
            } catch (\Exception $e) {
                if (method_exists($e, 'getStatusCode') && $e->getStatusCode() === 404) {
                    Cache::forget($key);
                }
            }
        }
        $stored = Cache::get($key);
        if (!$stored) {
            return [];
        }
        preg_match_all(self::LINE, Crypt::decryptString($stored), $found, PREG_SET_ORDER);
        $variables = [];
        foreach ($found as $m) {
            if (str_starts_with(ltrim($m[1]), '#') || str_contains($m[2], '.') || str_contains($m[2], '-')) {
                continue;
            }
            $value = trim($m[3]);
            if (preg_match('/^"((?:\\\\.|[^"\\\\])*)"/', $value, $quoted)) {
                $value = strtr($quoted[1], ['\\n' => "\n", '\\"' => '"', '\\\\' => '\\']);
            } elseif (preg_match("/^'([^']*)'/", $value, $quoted)) {
                $value = $quoted[1];
            } else {
                $value = trim(preg_split('/\s+#/', $value)[0]);
            }
            if (strlen($value) <= 4096 && !str_contains($value, "\0")) {
                $variables[$m[2]] = $value;
            }
        }

        return array_slice($variables, 0, 100, true);
    }
}
