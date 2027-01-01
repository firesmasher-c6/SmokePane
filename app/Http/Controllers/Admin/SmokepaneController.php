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
use Pterodactyl\Models\Node;
use Pterodactyl\Services\Smokepane\ReverseProxy;
use Pterodactyl\Services\Smokepane\CurseForge;
use Pterodactyl\Services\Smokepane\PhpMyAdmin;
use Pterodactyl\Services\Smokepane\Turnstile;
use Pterodactyl\Services\Smokepane\Subdomains;
use Pterodactyl\Exceptions\DisplayException;

class SmokepaneController extends Controller
{
    public const VERSION = '1.7.0';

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

        $defaults = ['mods' => true, 'plugins' => true, 'modpacks' => true, 'versions' => true, 'off' => [], 'custom' => [], 'logo' => '', 'splitter' => false, 'split' => [], 'startup' => false, 'startupnests' => [], 'startupeggs' => [], 'eggchange' => true, 'importer' => false, 'subdomains' => false, 'players' => true, 'bin' => true, 'bin_days' => 3, 'bin_skip' => '', 'import_ports' => '22, 222, 2022, 2222, 8022', 'wiper' => true, 'addons' => true, 'spigot' => true, 'curseforge' => false, 'proxies' => false, 'registration' => false, 'signup_url' => '', 'lowres' => ['enabled' => false, 'memory' => 95, 'disk' => 90, 'cpu' => 0, 'title' => '', 'message' => '']];
        $config = array_merge($defaults, is_array($saved) ? $saved : []);
        foreach (['off', 'custom', 'split', 'startupnests', 'startupeggs'] as $key) {
            $config[$key] = is_array($config[$key]) ? $config[$key] : [];
        }
        $config['custom'] = array_values(array_filter($config['custom'], 'is_array'));
        $config['logo'] = is_string($config['logo']) ? $config['logo'] : '';

        return $config;
    }

    /** SFTP ports the importer may connect to. */
    public static function importPorts(): array
    {
        preg_match_all('/\d+/', (string) self::config()['import_ports'], $found);

        return array_values(array_unique(array_filter(array_map('intval', $found[0]), fn ($port) => $port > 0 && $port < 65536))) ?: [22];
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

    public const INSTALLERS = ['plugins' => 'Plugin Installer', 'mods' => 'Mod Installer', 'modpacks' => 'Modpack Installer', 'versions' => 'Version Changer', 'addons' => 'Bedrock Addon Installer'];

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
            'config' => self::config(), 'nests' => Nest::query()->with('eggs')->orderBy('name')->get(), 'builtin' => self::BUILTIN, 'providers' => Sso::PROVIDERS, 'sso' => Sso::all(), 'turnstile' => Turnstile::config(), 'subdomains' => Subdomains::config(), 'curseforge' => CurseForge::config(), 'proxy' => ReverseProxy::config(), 'proxyNodes' => Node::query()->orderBy('name')->get(['id', 'name']),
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
            'bin_days' => 'required|integer|between:1,90',
            'bin_skip' => 'nullable|string|max:2000',
            'lowres.memory' => 'required|integer|between:0,100',
            'lowres.disk' => 'required|integer|between:0,100',
            'lowres.cpu' => 'required|integer|between:0,100',
            'lowres.title' => 'nullable|string|max:80',
            'lowres.message' => 'nullable|string|max:500',
            'import_ports' => ['required', 'string', 'max:300', 'regex:/^[\d\s,]+$/'],
            'logo_file' => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:1024',
            'sso' => 'nullable|array',
            'signup_url' => ['nullable', 'url', 'regex:~^https?://~i', 'max:255'],
            'pma_url' => ['nullable', 'required_if:pma_enabled,1', 'url', 'regex:~^https?://~i', 'max:255'],
            'subdomains.token' => 'nullable|string|max:200',
            'subdomains.devs_token' => 'nullable|string|max:500',
            'subdomains.dynv6_token' => 'nullable|string|max:200',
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
            'proxy' => 'nullable|array',
            'proxy.limit' => 'nullable|integer|between:0,100',
            'proxy.lifetime' => 'nullable|integer|between:0,168',
            'proxy.token' => 'nullable|string|max:200',
            'proxy.dynv6_token' => 'nullable|string|max:200',
            'proxy.domains' => 'nullable|string|max:2000',
            'proxy.nodes.*.url' => 'nullable|url|max:200',
            'proxy.nodes.*.token' => 'nullable|string|min:32|max:200',
            'proxy.nodes.*.ip' => 'nullable|ipv4',
            'proxy.nodes.*.cert' => 'nullable|string|max:5000',
            'curseforge' => 'nullable|array',
            'curseforge.key' => 'nullable|string|max:200',
            'curseforge.sort' => ['nullable', Rule::in(array_keys(CurseForge::SORTS))],
            'curseforge.*_game' => 'nullable|integer|min:1',
            'curseforge.*_class' => 'nullable|integer|min:1',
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
        try {
            $proxies = (bool) ReverseProxy::save((array) $request->input('proxy', []));
        } catch (DisplayException $e) {
            throw ValidationException::withMessages(['proxy.domains' => $e->getMessage()]);
        }
        $turnstile = Turnstile::save((array) $request->input('turnstile', []));

        $forge = CurseForge::save((array) $request->input('curseforge', []), $request->boolean('curseforge_forget'));

        File::ensureDirectoryExists(public_path('smokepane'));
        \Pterodactyl\Services\Smokepane\JsonFile::write(public_path('smokepane/addons.json'), json_encode(array_merge(self::config(), [
            'plugins' => $request->boolean('plugins'),
            'addons' => $request->boolean('addons'),
            'spigot' => $request->boolean('spigot'),
            'curseforge' => $forge,
            'proxies' => $proxies,
            'mods' => $request->boolean('mods'),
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
            'registration' => $request->boolean('registration'),
            'signup_url' => (string) $request->input('signup_url'),
            'importer' => $request->boolean('importer'),
            'players' => $request->boolean('players'),
            'bin' => $request->boolean('bin'),
            'import_ports' => (string) $request->input('import_ports'),
            'bin_days' => (int) $request->input('bin_days'),
            'bin_skip' => (string) $request->input('bin_skip'),
            'wiper' => $request->boolean('wiper'),
            'lowres' => [
                'enabled' => $request->boolean('lowres.enabled'),
                'memory' => (int) $request->input('lowres.memory'),
                'disk' => (int) $request->input('lowres.disk'),
                'cpu' => (int) $request->input('lowres.cpu'),
                'title' => (string) $request->input('lowres.title'),
                'message' => (string) $request->input('lowres.message'),
            ],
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
