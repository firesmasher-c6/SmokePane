<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\File;

class Appearance
{
    public const COLORS = [
        'bg' => ['Background', '#09090b'],
        'surface' => ['Menus and table headers', '#111113'],
        'sidebar' => ['Sidebar', '#09090b'],
        'panel' => ['Panel tint', '#ffffff'],
        'text' => ['Text', '#fafafa'],
        'mute' => ['Secondary text', '#a1a1aa'],
        'accent' => ['Accent and focus', '#e4e4e7'],
        'primary' => ['Primary button', '#fafafa'],
    ];

    public const RANGES = [
        'radius' => ['Corner rounding (%)', 0, 160, 100],
        'tint' => ['Panel tint strength (%)', 0, 20, 5],
        'blur' => ['Glass blur (px)', 0, 30, 14],
        'glow' => ['Background glow (%)', 0, 30, 7],
    ];

    public const FONTS = [
        'default' => ['Smokepane (Instrument Sans, Syne)', null],
        'system' => ['System', 'system-ui, -apple-system, "Segoe UI", sans-serif'],
        'serif' => ['Serif', '"Instrument Serif", Georgia, serif'],
        'mono' => ['Monospace', '"Geist Mono", ui-monospace, monospace'],
    ];

    public const PRESETS = [
        'Smoke' => [],
        'Midnight' => ['bg' => '#070b16', 'surface' => '#0f1629', 'sidebar' => '#0a1020', 'panel' => '#8fb0ff', 'mute' => '#97a3bf', 'accent' => '#7aa2ff', 'primary' => '#7aa2ff'],
        'Forest' => ['bg' => '#07100c', 'surface' => '#0f1b15', 'sidebar' => '#0a140f', 'panel' => '#9fe8bd', 'mute' => '#96ab9f', 'accent' => '#5fd394', 'primary' => '#5fd394'],
        'Ember' => ['bg' => '#110a08', 'surface' => '#1c110d', 'sidebar' => '#150d0a', 'panel' => '#ffc2a3', 'mute' => '#b3a099', 'accent' => '#ff8a4c', 'primary' => '#ff8a4c'],
        'Violet' => ['bg' => '#0c0914', 'surface' => '#171126', 'sidebar' => '#100c1c', 'panel' => '#c9b3ff', 'mute' => '#a59db8', 'accent' => '#a98bfa', 'primary' => '#a98bfa'],
    ];

    public static function defaults(): array
    {
        return array_map(fn ($c) => $c[1], self::COLORS)
            + array_map(fn ($r) => $r[3], self::RANGES)
            + ['font' => 'default', 'image' => '', 'css' => ''];
    }

    public static function config(): array
    {
        $file = public_path('smokepane/appearance.json');
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read($file);

        return array_merge(self::defaults(), is_array($saved) ? $saved : []);
    }

    public static function save(array $input): void
    {
        $config = array_merge(self::defaults(), array_intersect_key($input, self::defaults()));
        $config['image'] = (string) $config['image'];
        $config['css'] = (string) $config['css'];
        foreach (array_keys(self::RANGES) as $key) {
            $config[$key] = (int) $config[$key];
        }
        File::ensureDirectoryExists(public_path('smokepane'));
        JsonFile::write(public_path('smokepane/appearance.json'), json_encode($config));
        JsonFile::write(public_path('smokepane/appearance.css'), self::css($config));
        File::chmod(public_path('smokepane/appearance.json'), 0644);
        File::chmod(public_path('smokepane/appearance.css'), 0644);
    }

    private static function rgb(string $hex): string
    {
        return implode(' ', array_map('hexdec', str_split(ltrim($hex, '#'), 2)));
    }

    /** The saved look mapped onto the admin panel's own styles. Empty until something is saved. */
    public static function adminCss(): string
    {
        if (!is_readable(public_path('smokepane/appearance.json'))) {
            return '';
        }
        $c = self::config();
        $r = $c['radius'] / 100;
        $tint = self::rgb($c['panel']);
        $a = $c['tint'] / 100;
        [$red, $green, $blue] = array_map('intval', explode(' ', self::rgb($c['primary'])));
        $on = ($red * 299 + $green * 587 + $blue * 114) / 1000 > 140 ? '#09090b' : '#ffffff';
        $css = ":root:root { --bg: {$c['bg']}; --panel: {$c['surface']}; --bone: {$c['text']}; --mute: {$c['mute']}; "
            . '--r-ctl: ' . 10 * $r . 'px; --r-row: ' . 14 * $r . 'px; --r-panel: ' . 24 * $r . 'px; '
            . "--fill: linear-gradient(180deg, rgb($tint / $a), rgb($tint / " . round($a * 0.45, 3) . ")); }\n"
            . "body .sp-side, body .sp-top { background: {$c['sidebar']}; }\n"
            . "body .wrapper .content-wrapper { background: radial-gradient(60vmax 38vmax at 50% -8%, rgb(255 255 255 / " . $c['glow'] / 100 . "), transparent 70%), {$c['bg']} !important; }\n"
            . "body .btn-primary, body .btn-success { background: {$c['primary']} !important; border-color: {$c['primary']} !important; color: $on !important; }\n"
            . "body :focus-visible { outline-color: {$c['accent']} !important; }\n";
        if ($font = self::FONTS[$c['font']][1] ?? null) {
            $css .= "body, body .wrapper, body h1, body h2, body h3, body h4, body .box-title, body .sp-brand { font-family: $font !important; }\n";
        }
        if ($c['image'] !== '') {
            $veil = 'rgb(' . self::rgb($c['bg']) . ' / 0.72)';
            $css .= "body .wrapper .content-wrapper { background: linear-gradient($veil, $veil), url(\"{$c['image']}\") center / cover fixed !important; }\n"
                . "body .skin-blue .wrapper, body .wrapper { background: transparent !important; }\n";
            $solid = 'rgb(' . self::rgb($c['surface']) . ' / 0.92)';
            $css .= "body .wrapper .content :is(.box, .small-box, .info-box, .nav-tabs-custom, .callout, form.ax, form.an, form.rl, div.sr) { background: $solid !important; }\n"
                . "body .wrapper .content :is(form.ax, form.an, form.rl, div.sr) { padding: 20px; border: 1px solid var(--line); border-radius: var(--r-panel, 16px); }\n";
        }

        return $css;
    }

    private static function css(array $c): string
    {
        $vars = [];
        foreach (array_keys(self::COLORS) as $key) {
            $vars[] = "--sp-$key: " . self::rgb($c[$key]);
        }
        [$r, $g, $b] = array_map('intval', explode(' ', self::rgb($c['primary'])));
        $vars[] = '--sp-on-primary: ' . (($r * 299 + $g * 587 + $b * 114) / 1000 > 140 ? '9 9 11' : '255 255 255');
        $vars[] = '--sp-radius: ' . ($c['radius'] / 100);
        $vars[] = "--blur: blur({$c['blur']}px) saturate(115%)";
        $tint = self::rgb($c['panel']);
        $vars[] = "--sp-hi: $tint";
        $a = $c['tint'] / 100;
        $vars[] = "--glass-fill: linear-gradient(180deg, rgb($tint / $a), rgb($tint / " . round($a * 0.45, 3) . '))';
        $vars[] = "--glass-fill-strong: linear-gradient(180deg, rgb($tint / " . round($a * 1.4, 3) . "), rgb($tint / " . round($a * 0.7, 3) . '))';
        $vars[] = '--sp-glow: ' . ($c['glow'] / 100);
        if ($font = self::FONTS[$c['font']][1] ?? null) {
            $vars[] = "--sp-font-sans: $font";
            $vars[] = "--sp-font-display: $font";
        }
        $css = ':root:root { ' . implode('; ', $vars) . "; }\n";
        if ($c['image'] !== '') {
            $veil = 'rgb(' . self::rgb($c['bg']) . ' / 0.72)';
            $css .= "body::before { background: linear-gradient($veil, $veil), url(\"{$c['image']}\") center / cover no-repeat; }\n";
        }

        return $css . $c['css'] . "\n";
    }
}
