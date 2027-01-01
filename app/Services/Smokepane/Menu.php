<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\File;

/** Sidebar layouts and footer, edited in Admin → Menus & Footer and read by both panels. */
class Menu
{
    public const ICONS = [
        'link' => 'M10 13a5 5 0 0 0 7.5.5l3-3a5 5 0 0 0-7-7L12 5M14 11a5 5 0 0 0-7.5-.5l-3 3a5 5 0 0 0 7 7L12 19',
        'home' => 'M3 11l9-8 9 8v10h-6v-6H9v6H3z',
        'star' => 'M12 3l2.8 5.8 6.2.9-4.5 4.4 1 6.2L12 17.3l-5.5 3 1-6.2L3 9.7l6.2-.9z',
        'heart' => 'M12 20S3 14.5 3 8.5A4.5 4.5 0 0 1 12 6a4.500 4.500 0 0 1 9 2.500C21 14.500 12 20 12 20z',
        'chat' => 'M21 12a8 8 0 0 1-11.500 7.200L3 21l1.800-6.500A8 8 0 1 1 21 12z',
        'book' => 'M4 5a2 2 0 0 1 2-2h14v16H6a2 2 0 0 0-2 2zM4 21V5',
        'card' => 'M3 5h18v14H3zM3 10h18',
        'cart' => 'M3 4h2l2.500 11h11L21 7H6M9 20h.01M17 20h.01',
        'shield' => 'M12 3l8 3v6c0 5-3.500 8-8 9-4.500-1-8-4-8-9V6z',
        'globe' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM3 12h18M12 3c3 3 3 15 0 18M12 3c-3 3-3 15 0 18',
        'bell' => 'M6 9a6 6 0 0 1 12 0c0 7 3 7 3 9H3c0-2 3-2 3-9M10 21h4',
        'life' => 'M12 3a9 9 0 1 0 0 18 9 9 0 0 0 0-18zM12 8a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM5.600 5.600l3.600 3.600M14.800 14.800l3.600 3.600M18.400 5.600l-3.600 3.600M9.200 14.800l-3.600 3.600',
    ];

    /** The icons both panels draw by default, so the editor preview matches them. Keep in step with the routers. */
    public const REAL = [
        'dashboard' => 'M3 3h7v7H3zM14 3h7v7h-7zM14 14h7v7h-7zM3 14h7v7H3z',
        'admin' => 'M20 13c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V5l8-3 8 3z',
        'privacy' => 'M3 3l18 18M10.6 5.1A10 10 0 0 1 12 5c6.500 0 10 7 10 7a17 17 0 0 1-3 3.800M6.6 6.600C3.700 8.500 2 12 2 12s3.500 7 10 7a10 10 0 0 0 4.400-1M9.900 9.900a3 3 0 0 0 4.200 4.200',
        'account:Account' => 'M19 21v-2a4 4 0 0 0-4-4H9a4 4 0 0 0-4 4v2M12 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8z',
        'account:API Credentials' => 'M15.5 7.5 19 4M21 2l-9.6 9.6M7.5 10a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11z',
        'account:SSH Keys' => 'M4 17l6-6-6-6M12 19h8',
        'account:Activity' => 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l4 2',
        'back' => 'M15 18l-6-6 6-6',
        'manage' => 'M20 13c0 5-3.5 7.5-8 9-4.5-1.5-8-4-8-9V5l8-3 8 3z',
        'Console' => 'M4 17l6-6-6-6M12 19h8',
        'Players' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
        'Activity' => 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l4 2',
        'Bandwidth' => 'M4 19a10 10 0 1 1 16 0M12 14l4-4',
        'Files' => 'M4 20a2 2 0 0 1-2-2V6a2 2 0 0 1 2-2h5l2 3h9a2 2 0 0 1 2 2v9a2 2 0 0 1-2 2z',
        'Configs' => 'M14 2H5v20h14V7zM14 2v5h5M8 13h8M8 17h6',
        'Databases' => 'M12 2c5 0 9 1.3 9 3s-4 3-9 3-9-1.3-9-3 4-3 9-3zM3 5v14c0 1.7 4 3 9 3s9-1.3 9-3V5M3 12c0 1.7 4 3 9 3s9-1.3 9-3',
        'Backups' => 'M2 3h20v5H2zM4 8v13h16V8M10 12h4',
        'Importer' => 'M21 15v4a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2v-4M7 10l5 5 5-5M12 15V3',
        'Minecraft' => 'm12 2 9 5v10l-9 5-9-5V7zM3 7l9 5 9-5M12 12v10',
        'Versions' => 'm12 2 10 5-10 5L2 7zM2 17l10 5 10-5M2 12l10 5 10-5',
        'Plugins' => 'M10 4a2 2 0 0 1 4 0v2h4v4h2a2 2 0 0 1 0 4h-2v6h-5v-2a2 2 0 0 0-4 0v2H4v-5h2a2 2 0 0 0 0-4H4V6h6z',
        'Proxies' => 'M9 3h6v6H9zM3 15h6v6H3zM15 15h6v6h-6zM12 9v3M6 15v-3h12v3',
        'Mods' => 'M21 16V8l-9-5-9 5v8l9 5zM3 8l9 5 9-5M12 13v8',
        'Modpacks' => 'M21 16V8l-9-5-9 5v8l9 5zM3 8l9 5 9-5M12 13v8M7.5 5.5l9 5',
        'Addons' => 'M4 8h16v12H4zM3 4h18v4H3zM9 12h6',
        'Network' => 'M12 2a10 10 0 1 0 0 20 10 10 0 0 0 0-20zM2 12h20M12 2c3 3 4 6 4 10s-1 7-4 10c-3-3-4-6-4-10s1-7 4-10z',
        'Subdomains' => 'M10 14a5 5 0 0 0 7 0l3-3a5 5 0 0 0-7-7l-1 1M14 10a5 5 0 0 0-7 0l-3 3a5 5 0 0 0 7 7l1-1',
        'Startup' => 'M4.5 16.5c-1.5 1.3-2 5-2 5s3.7-.5 5-2c.7-.8.7-2.1-.1-2.9a2.2 2.2 0 0 0-2.9-.1zM12 15l-3-3a22 22 0 0 1 2-4A13 13 0 0 1 22 2c0 2.7-.8 7.5-6 11a22 22 0 0 1-4 2zM9 12H4s.5-3 2-4c1.6-1.1 5 0 5 0M12 15v5s3-.5 4-2c1.1-1.6 0-5 0-5',
        'Environment' => 'M15.5 7.5 19 4M21 2l-9.6 9.6M7.5 10a5.5 5.5 0 1 0 0 11 5.5 5.5 0 0 0 0-11z',
        'Schedules' => 'M3 5h18v16H3zM16 3v4M8 3v4M3 11h18',
        'Wiper' => 'M3 12a9 9 0 1 0 3-6.7L3 8M3 3v5h5M12 7v5l4 2',
        'Users' => 'M16 21v-2a4 4 0 0 0-4-4H6a4 4 0 0 0-4 4v2M9 3a4 4 0 1 0 0 8 4 4 0 0 0 0-8zM22 21v-2a4 4 0 0 0-3-3.9M16 3.1a4 4 0 0 1 0 7.8',
        'Splitter' => 'M2 3h20v7H2zM2 14h20v7H2zM6 6.5h.01M6 17.5h.01',
        'Settings' => 'M4 21v-7M4 10V3M12 21v-9M12 8V3M20 21v-5M20 12V3M1 14h6M9 8h6M17 16h6',
    ];

    public const SIDEBARS = ['dashboard' => 'Dashboard and account', 'server' => 'Server', 'admin' => 'Admin'];

    /** Built-in layouts: [group heading, [key => name]]. Client keys must match the routers. */
    private const CATALOG = [
        'dashboard' => [
            ['Menu', ['dashboard' => 'Dashboard', 'admin' => 'Admin', 'privacy' => 'Privacy Settings']],
            ['Your servers', ['servers' => 'Server list']],
            ['Account', ['account:Account' => 'Account', 'account:API Credentials' => 'API Credentials', 'account:SSH Keys' => 'SSH Keys', 'account:Activity' => 'Activity']],
        ],
        'server' => [
            ['', ['back' => 'Dashboard']],
            ['Server', ['Console' => 'Console', 'Players' => 'Player Manager', 'Activity' => 'Activity', 'Bandwidth' => 'Bandwidth']],
            ['Files and data', ['Files' => 'File Manager', 'Configs' => 'Config Editor', 'Databases' => 'Databases', 'Backups' => 'Backups', 'Importer' => 'Server Importer']],
            ['Content', ['Minecraft' => 'Minecraft', 'Versions' => 'Version Changer', 'Plugins' => 'Plugin Installer', 'Mods' => 'Mod Installer', 'Modpacks' => 'Modpack Installer', 'Addons' => 'Addons']],
            ['Network', ['Network' => 'Network', 'Subdomains' => 'Subdomains', 'Proxies' => 'Reverse Proxy']],
            ['Configuration', ['Startup' => 'Startup', 'Environment' => 'Environment Variables', 'Schedules' => 'Schedules', 'Wiper' => 'Server Wiper']],
            ['Manage', ['Users' => 'Users', 'Splitter' => 'Server Splitter', 'Settings' => 'Settings']],
            ['', ['manage' => 'Manage in admin']],
        ],
        'admin' => [
            ['', ['index' => 'Overview']],
            ['Infrastructure', ['servers' => 'Servers', 'nodes' => 'Nodes', 'locations' => 'Locations', 'databases' => 'Databases', 'mounts' => 'Mounts']],
            ['Eggs', ['nests' => 'Nests', 'smokepane/eggs' => 'Egg Catalog']],
            ['People and access', ['users' => 'Users', 'smokepane/roles' => 'Admin Roles', 'smokepane/rules' => 'SSO Rules']],
            ['Theme', ['smokepane/appearance' => 'Panel Appearance', 'smokepane/menu' => 'Menus & Footer', 'smokepane' => 'Add-ons', 'smokepane/splitter' => 'Server Splitter', 'smokepane/announcements' => 'Announcements', 'smokepane/emails' => 'Email Templates']],
            ['System', ['settings' => 'Settings', 'api' => 'Application API']],
        ],
    ];

    public const FOOTER = ['text' => '© {year} {name}', 'account' => true, 'links' => []];

    private static function path(): string
    {
        return public_path('smokepane/menu.json');
    }

    public static function names(string $sidebar): array
    {
        return array_merge(...array_column(self::CATALOG[$sidebar], 1));
    }

    public static function defaults(string $sidebar): array
    {
        return array_map(fn ($g) => [
            'label' => $g[0],
            'items' => array_map(fn ($key) => ['key' => (string) $key], array_keys($g[1])),
        ], self::CATALOG[$sidebar]);
    }

    public static function config(): array
    {
        $saved = JsonFile::read(self::path()) ?? [];

        return [
            'sidebars' => $saved['sidebars'] ?? [],
            'footer' => array_merge(self::FOOTER, $saved['footer'] ?? []),
        ];
    }

    /** The saved layout plus anything added by a later version, so new pages never go missing. */
    public static function layout(string $sidebar): array
    {
        $groups = self::config()['sidebars'][$sidebar] ?? null;
        if (!$groups) {
            return self::defaults($sidebar);
        }
        $known = [];
        foreach ($groups as $group) {
            $known = array_merge($known, array_column($group['items'], 'key'));
        }
        foreach (self::defaults($sidebar) as $default) {
            $missing = array_values(array_filter($default['items'], fn ($i) => !in_array($i['key'], $known, true)));
            if (!$missing) {
                continue;
            }
            $at = array_search($default['label'], array_column($groups, 'label'), true);
            $at = $at === false ? count($groups) - 1 : $at;
            $groups[$at]['items'] = array_merge($groups[$at]['items'], $missing);
        }

        return $groups;
    }

    public static function safeUrl(string $url): bool
    {
        return (bool) preg_match('#^(https?://|/(?![/\\\\]))[^\s"\'<>\\\\]*$#i', $url);
    }

    private static function text(mixed $value, int $max): string
    {
        return is_string($value) ? mb_substr(trim($value), 0, $max) : '';
    }

    private static function sidebar(string $sidebar, array $groups): array
    {
        $names = self::names($sidebar);
        $seen = [];
        $out = [];
        foreach (array_slice($groups, 0, 20) as $group) {
            $items = [];
            foreach (array_slice((array) ($group['items'] ?? []), 0, 60) as $item) {
                $key = self::text($item['key'] ?? '', 80);
                $custom = str_starts_with($key, 'link:');
                if (isset($seen[$key]) || (!$custom && !isset($names[$key]))) {
                    continue;
                }
                $clean = ['key' => $key];
                if ($label = self::text($item['label'] ?? '', 40)) {
                    $clean['label'] = $label;
                }
                if (isset(self::ICONS[$item['icon'] ?? ''])) {
                    $clean['icon'] = $item['icon'];
                }
                if ($custom) {
                    $url = self::text($item['url'] ?? '', 500);
                    if (!isset($clean['label']) || !self::safeUrl($url)) {
                        continue;
                    }
                    $clean['url'] = $url;
                }
                // The editor itself can never be hidden.
                if (!empty($item['hidden']) && $key !== 'smokepane/menu') {
                    $clean['hidden'] = true;
                }
                $seen[$key] = true;
                $items[] = $clean;
            }
            $out[] = ['label' => self::text($group['label'] ?? '', 40), 'items' => $items];
        }

        return $out;
    }

    public static function save(array $input): void
    {
        $sidebars = [];
        foreach (array_keys(self::SIDEBARS) as $key) {
            $groups = $input['sidebars'][$key] ?? null;
            if (!is_array($groups) || !$groups) {
                continue;
            }
            $clean = self::sidebar($key, $groups);
            if ($clean && $clean !== self::defaults($key)) {
                $sidebars[$key] = $clean;
            }
        }
        $footer = (array) ($input['footer'] ?? []);
        $links = [];
        foreach (array_slice((array) ($footer['links'] ?? []), 0, 10) as $link) {
            $label = self::text($link['label'] ?? '', 40);
            $url = self::text($link['url'] ?? '', 500);
            if ($label !== '' && self::safeUrl($url)) {
                $clean = ['label' => $label, 'url' => $url];
                if (isset(self::ICONS[$link['icon'] ?? ''])) {
                    $clean['icon'] = $link['icon'];
                }
                if (($link['style'] ?? '') === 'button') {
                    $clean['style'] = 'button';
                    $color = $link['color'] ?? '';
                    $clean['color'] = is_string($color) && preg_match('/^#[0-9a-f]{6}$/i', $color) ? $color : '#27272a';
                }
                $links[] = $clean;
            }
        }
        File::ensureDirectoryExists(public_path('smokepane'));
        JsonFile::write(self::path(), json_encode([
            'sidebars' => (object) $sidebars,
            'footer' => [
                'text' => self::text($footer['text'] ?? self::FOOTER['text'], 200),
                'account' => !empty($footer['account']),
                'links' => $links,
            ],
            'icons' => self::ICONS,
        ]));
        File::chmod(self::path(), 0644);
    }

    /** Black or white, whichever reads better on a button color. */
    public static function textOn(string $hex): string
    {
        [$r, $g, $b] = sscanf($hex, '#%02x%02x%02x');

        return (0.299 * $r + 0.587 * $g + 0.114 * $b) > 150 ? '#09090b' : '#ffffff';
    }

    public static function reset(): void
    {
        File::delete(self::path());
    }
}
