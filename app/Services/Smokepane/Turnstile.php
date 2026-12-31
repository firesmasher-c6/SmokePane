<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Crypt;

/** Cloudflare Turnstile settings. The secret stays in storage/, never in public/. */
class Turnstile
{
    private static function file(): string
    {
        return storage_path('app/smokepane-turnstile.json');
    }

    public static function config(): array
    {
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read(self::file());

        return array_merge(['enabled' => false, 'site' => '', 'secret' => ''], is_array($saved) ? $saved : []);
    }

    public static function active(): bool
    {
        $c = self::config();

        return $c['enabled'] && $c['site'] && $c['secret'];
    }

    /** An empty secret keeps the saved one. Returns the site key the login page may use, or ''. */
    public static function save(array $input): string
    {
        $secret = trim((string) ($input['secret'] ?? ''));
        \Pterodactyl\Services\Smokepane\JsonFile::write(self::file(), json_encode([
            'enabled' => !empty($input['enabled']),
            'site' => trim((string) ($input['site'] ?? '')),
            'secret' => $secret !== '' ? Crypt::encryptString($secret) : self::config()['secret'],
        ]), 0600);
        File::chmod(self::file(), 0600);

        return self::active() ? self::config()['site'] : '';
    }
}
