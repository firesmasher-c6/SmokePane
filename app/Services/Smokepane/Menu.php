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
            ['Server', ['Console' => 'Console', 'Players' => 'Players', 'Activity' => 'Activity', 'Bandwidth' => 'Bandwidth']],
            ['Files and data', ['Files' => 'Files', 'Configs' => 'Configs', 'Databases' => 'Databases', 'Backups' => 'Backups', 'Importer' => 'Importer']],
            ['Content', ['Versions' => 'Versions', 'Plugins' => 'Plugins', 'Modpacks' => 'Modpacks', 'Addons' => 'Addons']],
            ['Network', ['Network' => 'Network', 'Subdomains' => 'Subdomains']],
            ['Configuration', ['Startup' => 'Startup', 'Environment' => 'Environment', 'Schedules' => 'Schedules', 'Wiper' => 'Server Wiper']],
            ['Manage', ['Users' => 'Users', 'Splitter' => 'Splitter', 'Settings' => 'Settings']],
            ['', ['manage' => 'Manage in admin']],
        ],
        'admin' => [
            ['', ['index' => 'Overview']],
            ['Infrastructure', ['servers' => 'Servers', 'nodes' => 'Nodes', 'locations' => 'Locations', 'databases' => 'Databases', 'mounts' => 'Mounts']],
            ['Eggs', ['nests' => 'Nests', 'smokepane/eggs' => 'Egg Catalog']],
            ['People and access', ['users' => 'Users', 'smokepane/roles' => 'Admin Roles', 'smokepane/rules' => 'SSO Rules']],
            ['Theme', ['smokepane/appearance' => 'Panel Appearance', 'smokepane/menu' => 'Menus & Footer', 'smokepane' => 'Add-ons', 'smokepane/splitter' => 'Server Splitter', 'smokepane/announcements' => 'Announcements']],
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
