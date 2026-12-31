<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Pterodactyl\Models\Nest;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Http\Controllers\Controller;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Services\Smokepane\Sso;
use Pterodactyl\Services\Smokepane\Roles;
use Pterodactyl\Services\Smokepane\PhpMyAdmin;
use Pterodactyl\Services\Smokepane\Turnstile;
use Pterodactyl\Services\Smokepane\Subdomains;
use Pterodactyl\Exceptions\DisplayException;

class SmokepaneController extends Controller
{
    public const VERSION = '1.5.0';

    public const BUILTIN = ['Paper', 'Folia', 'Velocity', 'Purpur', 'Vanilla', 'Snapshot', 'Fabric',
        'Leaf', 'DivineMC', 'Canvas', 'Leaves', 'Pufferfish', 'ASPaper', 'Mohist', 'Arclight', 'Sponge', 'BungeeCord', 'Waterfall'];

    /** The extension comes from the file's content and an allow list, never from its name. */
    private static function imageExtension($upload): string
    {
        $extension = $upload->guessExtension();
        abort_unless(in_array($extension, ['png', 'jpg', 'jpeg', 'webp', 'gif'], true), 422, 'Upload a PNG, JPEG, WebP or GIF image.');

        return $extension;
    }

    public static function config(): array
    {
        $file = public_path('smokepane/addons.json');
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read($file);

        $defaults = ['plugins' => true, 'modpacks' => true, 'versions' => true, 'off' => [], 'custom' => [], 'logo' => '', 'splitter' => false, 'split' => [], 'startup' => false, 'startupnests' => [], 'startupeggs' => [], 'eggchange' => true, 'importer' => false, 'subdomains' => false, 'players' => true, 'bin' => true, 'wiper' => true];
        $config = array_merge($defaults, is_array($saved) ? $saved : []);
        foreach (['off', 'custom', 'split', 'startupnests', 'startupeggs'] as $key) {
            $config[$key] = is_array($config[$key]) ? $config[$key] : [];
        }
        $config['custom'] = array_values(array_filter($config['custom'], 'is_array'));
        $config['logo'] = is_string($config['logo']) ? $config['logo'] : '';

        return $config;
    }

    /** Whether this server's startup command may be edited. With no nests or eggs picked, all of them may. */
    public static function startupAllowed(Server $server): bool
    {
        $config = self::config();
        if (!$config['startup']) {
            return false;
        }
        if (!$config['startupnests'] && !$config['startupeggs']) {
            return true;
        }

        return in_array((int) $server->nest_id, $config['startupnests'], true)
            || in_array((int) $server->egg_id, $config['startupeggs'], true);
    }

    public const INSTALLERS = ['plugins' => 'Plugin Installer', 'modpacks' => 'Modpack Installer', 'versions' => 'Version Changer', 'addons' => 'Bedrock Addon Installer'];

    /** Nests and eggs each installer appears on. Until saved, the Java installers use the Minecraft nest. */
    public static function targets(): array
    {
        $saved = self::config()['targets'] ?? null;
        $minecraft = null;
        $targets = [];
        foreach (array_keys(self::INSTALLERS) as $key) {
            if (isset($saved[$key])) {
                $nests = $saved[$key]['nests'] ?? [];
            } elseif ($key === 'addons') {
                $nests = [];
            } else {
                $nests = $minecraft ??= Nest::query()->where('name', 'Minecraft')->pluck('id')->all();
            }
            $targets[$key] = [
                'nests' => array_map('intval', $nests),
                'eggs' => array_map('intval', $saved[$key]['eggs'] ?? []),
            ];
        }

        return $targets;
    }

    public function index()
    {
        return view('admin.smokepane', [
            'config' => self::config(), 'nests' => Nest::query()->with('eggs')->orderBy('name')->get(), 'builtin' => self::BUILTIN, 'providers' => Sso::PROVIDERS, 'sso' => Sso::all(), 'turnstile' => Turnstile::config(), 'subdomains' => Subdomains::config(),
        ]);
    }

    /** One row per version, from the software cards and their pasted "version url" lines. */
    private function versions(Request $request): array
    {
        $rows = [];
        foreach ((array) $request->input('software', []) as $i => $item) {
            $name = trim((string) ($item['name'] ?? ''));
            $lines = preg_split('/\R/', trim((string) ($item['versions'] ?? '')), -1, PREG_SPLIT_NO_EMPTY);
            if ($name === '') {
                if ($lines) {
                    throw ValidationException::withMessages(["software.$i.name" => 'Give every software with versions a name.']);
                }
                continue;
            }
            $icon = (string) ($item['icon'] ?? '');
            if ($upload = $request->file("software.$i.file")) {
                $file = sha1_file($upload->getRealPath()) . '.' . self::imageExtension($upload);
                File::ensureDirectoryExists(public_path('smokepane/icons'));
                File::copy($upload->getRealPath(), public_path("smokepane/icons/$file"));
                File::chmod(public_path("smokepane/icons/$file"), 0644);
                $icon = "/smokepane/icons/$file";
            }
            foreach ($lines as $line) {
                if (trim($line) === '') {
                    continue;
                }
                // "1.21.4 https://..." or just the URL, when the file name carries the version.
                if (!preg_match('#^\s*(?:(.*?)[\s,|=]+)?(https?://\S+)\s*$#i', $line, $match)) {
                    throw ValidationException::withMessages(["software.$i.versions" => "$name: no download URL in \"$line\"."]);
                }
                $version = trim($match[1], " \t,|=");
                if ($version === '' && preg_match('/\d+\.\d+(?:\.\d+)?/', basename((string) parse_url($match[2], PHP_URL_PATH)), $found)) {
                    $version = $found[0];
                }
                if ($version === '' || mb_strlen($version) > 30 || mb_strlen($match[2]) > 500) {
                    throw ValidationException::withMessages(["software.$i.versions" => "$name: write the version before the URL in \"$line\"."]);
                }
                $rows[] = [
                    'name' => $name, 'version' => $version, 'url' => $match[2], 'icon' => $icon,
                    'tag' => trim((string) ($item['tag'] ?? '')), 'text' => trim((string) ($item['text'] ?? '')),
                ];
            }
        }

        return $rows;
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $request->validate([
            'logo_file' => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:1024',
            'sso' => 'nullable|array',
            'pma_url' => ['nullable', 'required_if:pma_enabled,1', 'url', 'regex:~^https?://~i', 'max:255'],
            'subdomains.token' => 'nullable|string|max:200',
            'subdomains.domains' => 'nullable|string|max:2000',
            'subdomains.limit' => 'nullable|integer|between:0,100',
            'turnstile.site' => 'nullable|required_with:turnstile.enabled|string|max:100',
            'turnstile.secret' => [
                'nullable', 'string', 'max:200',
                Rule::requiredIf(fn () => $request->boolean('turnstile.enabled') && !Turnstile::config()['secret']),
            ],
            'sso.*.client_id' => 'nullable|string|max:200',
            'sso.*.secret' => 'nullable|string|max:500',
            'sso.oidc.name' => 'nullable|string|max:30',
            'sso.oidc.authorize' => 'nullable|url|starts_with:https://|max:500',
            'sso.oidc.token' => 'nullable|url|starts_with:https://|max:500',
            'sso.oidc.userinfo' => 'nullable|url|starts_with:https://|max:500',
            'software' => 'nullable|array|max:100',
            'targets' => 'nullable|array',
            'targets.*.nests.*' => 'integer|exists:nests,id',
            'targets.*.eggs.*' => 'integer|exists:eggs,id',
            'startupnests' => 'nullable|array',
            'startupnests.*' => 'integer|exists:nests,id',
            'startupeggs' => 'nullable|array',
            'startupeggs.*' => 'integer|exists:eggs,id',
            'software.*.name' => 'nullable|string|max:30',
            'software.*.tag' => 'nullable|string|max:20',
            'software.*.text' => 'nullable|string|max:240',
            'software.*.versions' => 'nullable|string|max:60000',
            'software.*.icon' => ['nullable', 'string', 'max:500', 'regex:#^(https://|/smokepane/icons/[a-f0-9]+\.(png|jpg|jpeg|webp|gif)$)#'],
            'software.*.file' => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:1024',
        ]);
        $custom = $this->versions($request);

        $logo = $request->boolean('logo_reset') ? '' : self::config()['logo'];
        if ($upload = $request->file('logo_file')) {
            $name = sha1_file($upload->getRealPath()) . '.' . self::imageExtension($upload);
            File::ensureDirectoryExists(public_path('smokepane/icons'));
            File::copy($upload->getRealPath(), public_path("smokepane/icons/$name"));
            File::chmod(public_path("smokepane/icons/$name"), 0644);
            $logo = "/smokepane/icons/$name";
        }

        $buttons = Sso::save((array) $request->input('sso', []));

        try {
            Subdomains::save((array) $request->input('subdomains', []));
        } catch (DisplayException $e) {
            throw ValidationException::withMessages(['subdomains.domains' => $e->getMessage()]);
        }
        $turnstile = Turnstile::save((array) $request->input('turnstile', []));

        File::ensureDirectoryExists(public_path('smokepane'));
        \Pterodactyl\Services\Smokepane\JsonFile::write(public_path('smokepane/addons.json'), json_encode(array_merge(self::config(), [
            'plugins' => $request->boolean('plugins'),
            'modpacks' => $request->boolean('modpacks'),
            'versions' => $request->boolean('versions'),
            'off' => array_values(array_diff(self::BUILTIN, (array) $request->input('on', []))),
            'custom' => $custom,
            'targets' => collect(self::INSTALLERS)->map(fn ($label, $key) => [
                'nests' => array_values(array_map('intval', (array) $request->input("targets.$key.nests", []))),
                'eggs' => array_values(array_map('intval', (array) $request->input("targets.$key.eggs", []))),
            ])->all(),
            'startup' => $request->boolean('startup'),
            'startupnests' => array_values(array_map('intval', (array) $request->input('startupnests', []))),
            'startupeggs' => array_values(array_map('intval', (array) $request->input('startupeggs', []))),
            'eggchange' => $request->boolean('eggchange'),
            'logo' => $logo,
            'sso' => $buttons,
            'turnstile' => $turnstile,
            'importer' => $request->boolean('importer'),
            'players' => $request->boolean('players'),
            'bin' => $request->boolean('bin'),
            'wiper' => $request->boolean('wiper'),
            'subdomains' => Subdomains::config()['enabled'],
        ])));
        // The sign-on secret unlocks database logins, so only super admins may change these.
        if ($request->has('pma_form') && $request->user()->root_admin && Roles::of($request->user()) === null) {
            $secret = PhpMyAdmin::config()['secret'];
            PhpMyAdmin::save([
                'enabled' => $request->boolean('pma_enabled'),
                'url' => rtrim((string) $request->input('pma_url'), '/'),
                'secret' => $secret === '' || $request->boolean('pma_regenerate') ? Str::random(48) : $secret,
            ]);
        }
        $alert->success('Add-on settings saved.')->flash();

        return redirect()->route('admin.smokepane');
    }
}
