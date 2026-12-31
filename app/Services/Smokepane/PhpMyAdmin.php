<?php

namespace Pterodactyl\Services\Smokepane;

/** phpMyAdmin settings. Off until an administrator turns it on. */
class PhpMyAdmin
{
    private static function file(): string
    {
        return storage_path('app/smokepane-phpmyadmin.json');
    }

    public static function config(): array
    {
        return array_merge(['enabled' => false, 'url' => '', 'secret' => ''], JsonFile::read(self::file()) ?? []);
    }

    public static function enabled(): bool
    {
        $config = self::config();

        return $config['enabled'] && $config['url'] !== '' && $config['secret'] !== '';
    }

    public static function save(array $config): void
    {
        JsonFile::write(self::file(), json_encode($config, JSON_PRETTY_PRINT), 0600);
    }
}
