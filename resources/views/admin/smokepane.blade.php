@extends('layouts.admin')

@section('title')
    Add-ons
@endsection

@section('content-header')
    <h1>Add-ons<small>Branding, installers and sign-in. Smokepane {{ \Pterodactyl\Http\Controllers\Admin\SmokepaneController::VERSION }}</small></h1>
@endsection

@section('content')
<form class="ax" action="{{ route('admin.smokepane') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <nav class="ax-nav" aria-label="Sections">
        @foreach (['brand' => ['paint-brush', 'Branding'], 'installers' => ['puzzle-piece', 'Features'], 'access' => ['server', 'Server access'], 'versions' => ['code-fork', 'Your versions'], 'signin' => ['sign-in', 'Sign-in'], 'security' => ['shield', 'Security'], 'subdomains' => ['link', 'Subdomains'], 'lowres' => ['exclamation-triangle', 'Low resources'], 'phpmyadmin' => ['database', 'phpMyAdmin']] as $id => [$icon, $label])
            @continue($id === 'phpmyadmin' && \Pterodactyl\Services\Smokepane\Roles::of(Auth::user()) !== null)
            <a href="#ax-{{ $id }}"><i class="fa fa-{{ $icon }}" aria-hidden="true"></i> {{ $label }}</a>
        @endforeach
    </nav>

    <section id="ax-brand">
        <header><h2>Branding</h2><p>The logo on the sidebar and the login page.</p></header>
        <div class="ax-row">
            <img class="ax-logo" id="ax-preview" src="{{ $config['logo'] ?: '/assets/svgs/pterodactyl.svg' }}" alt="Current logo">
            <div class="ax-grow">
                <input type="file" id="ax-file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload panel logo">
                <p class="ax-help">PNG, JPG, WEBP or GIF, up to 1 MB.</p>
                <label class="ax-check"><input type="checkbox" name="logo_reset" value="1"> Go back to the Pterodactyl logo</label>
            </div>
        </div>
    </section>

    <section id="ax-installers">
        <header><h2>Features</h2><p>What users can install and change on their own servers.</p></header>
        <div class="ax-toggles">
        @foreach (['plugins' => ['plug', 'Plugin Installer', 'Browse and add plugins.'], 'mods' => ['flask', 'Mod Installer', 'Browse and add mods.'], 'modpacks' => ['cubes', 'Modpack Installer', 'Install a whole modpack.'], 'versions' => ['code-fork', 'Version Changer', 'Switch server software and version.'], 'addons' => ['puzzle-piece', 'Bedrock Addon Installer', 'Add addons to a Bedrock world.'], 'spigot' => ['tint', 'Spigot plugins', 'Show Spigot (via SpiGet) in the Plugin Installer.'], 'eggchange' => ['exchange', 'Egg switching', 'Users can move a server to another egg in the same nest.'], 'startup' => ['terminal', 'Startup command editing', 'Users can run any command in their server’s container. Needs the startup.update permission.'], 'players' => ['users', 'Player Manager', 'Online players, inventories and moderation.'], 'importer' => ['cloud-download', 'Server Importer', 'Copy files from another host over SFTP or an archive link.'], 'wiper' => ['eraser', 'Server Wiper', 'Users can schedule file wipes, egg reinstalls and version installs.'], 'bin' => ['recycle', 'Recycle Bin', 'Deleted files are kept for a while, hidden from the file manager and SFTP. They still use disk space. Restart Wings once after installing.']] as $key => [$icon, $label, $help])
            <label class="ax-toggle">
                <i class="fa fa-{{ $icon }} ax-icon" aria-hidden="true"></i>
                <span><b>{{ $label }}</b><small>{{ $help }}</small></span>
                <input type="checkbox" role="switch" name="{{ $key }}" value="1" {{ $config[$key] ? 'checked' : '' }}>
            </label>
        @endforeach
        </div>
        <h3>Reverse Proxy</h3>
        <p class="ax-help">Web addresses for servers. Run <code>sh install.sh --agent</code> on each node first. Nodes without an agent URL are not offered it.</p>
        <label class="ax-toggle">
            <span><b>Enable reverse proxies</b><small>Users can point a web address at their server.</small></span>
            <input type="checkbox" role="switch" name="proxy[enabled]" value="1" {{ $proxy['enabled'] ? 'checked' : '' }}>
        </label>
        <label class="ax-toggle">
            <span><b>Send traffic through Cloudflare</b><small>Turns on the orange cloud for new records.</small></span>
            <input type="checkbox" role="switch" name="proxy[proxied]" value="1" {{ $proxy['proxied'] ? 'checked' : '' }}>
        </label>
        <label class="ax-toggle">
            <span><b>Temporary links</b><small>Every new proxy gets a random trycloudflare.com address instead of a domain. For testing only. Nodes need cloudflared.</small></span>
            <input type="checkbox" role="switch" name="proxy[tunnels]" value="1" {{ $proxy['tunnels'] ? 'checked' : '' }}>
        </label>
        <div class="ax-fields">
            <label>Renew temporary links every (hours, 0 = never)<input type="number" class="form-control" name="proxy[lifetime]" min="0" max="168" value="{{ $proxy['lifetime'] }}"></label>
            <label>Proxies per server<input type="number" class="form-control" name="proxy[limit]" min="0" max="100" value="{{ $proxy['limit'] }}"></label>
            <label>Cloudflare or dynv6 zones, separated by spaces (optional)<input class="form-control" name="proxy[domains]" value="{{ old('proxy.domains', implode(' ', array_keys($proxy['zones']))) }}"></label>
            <label>Cloudflare API token<input type="password" class="form-control" name="proxy[token]" autocomplete="new-password" placeholder="{{ $proxy['token'] ? 'Saved. Leave empty to keep it.' : 'Empty: use the Subdomains token' }}"></label>
            <label>dynv6 HTTP token<input type="password" class="form-control" name="proxy[dynv6_token]" autocomplete="new-password" placeholder="{{ $proxy['dynv6_token'] ? 'Saved. Leave empty to keep it.' : 'Empty: use the Subdomains token' }}"></label>
        </div>
        @foreach ($proxyNodes as $node)
            <fieldset class="ax-group">
                <legend>{{ $node->name }}</legend>
                <div class="ax-fields">
                    <label>Agent URL<input class="form-control" name="proxy[nodes][{{ $node->id }}][url]" value="{{ $proxy['nodes'][$node->id]['url'] ?? '' }}" placeholder="https://node.example.com:8686"></label>
                    <label>Agent token<input type="password" class="form-control" name="proxy[nodes][{{ $node->id }}][token]" autocomplete="new-password" placeholder="{{ !empty($proxy['nodes'][$node->id]['token']) ? 'Saved. Leave empty to keep it.' : '' }}"></label>
                    <label>Public IPv4 for DNS<input class="form-control" name="proxy[nodes][{{ $node->id }}][ip]" value="{{ $proxy['nodes'][$node->id]['ip'] ?? '' }}"></label>
                    <label>Agent certificate (self-signed only)<textarea class="form-control" name="proxy[nodes][{{ $node->id }}][cert]" rows="3" spellcheck="false">{{ $proxy['nodes'][$node->id]['cert'] ?? '' }}</textarea></label>
                </div>
            </fieldset>
        @endforeach
        <h3>CurseForge</h3>
        <p class="ax-help">Needs an API key from console.curseforge.com. Without one, CurseForge is hidden.</p>
        <div class="ax-fields">
            <label>API key<input type="password" class="form-control" name="curseforge[key]" autocomplete="new-password" placeholder="{{ $curseforge['key'] !== '' ? 'Saved. Leave empty to keep it.' : '' }}"></label>
            <label>Sort results by<select class="form-control" name="curseforge[sort]">
                @foreach (\Pterodactyl\Services\Smokepane\CurseForge::SORTS as $id => $label)
                    <option value="{{ $id }}" {{ (int) $curseforge['sort'] === $id ? 'selected' : '' }}>{{ $label }}</option>
                @endforeach
            </select></label>
        </div>
        @if ($curseforge['key'] !== '')
            <label class="ax-check"><input type="checkbox" name="curseforge_forget" value="1"> Remove the saved key</label>
        @endif
        <details class="ax-ids">
            <summary><b>CurseForge IDs</b><em>Advanced</em></summary>
            @foreach (['plugins' => 'Plugins', 'mods' => 'Mods', 'modpacks' => 'Modpacks', 'addons' => 'Bedrock addons'] as $type => $label)
                <div class="ax-idrow" role="group" aria-label="{{ $label }}">
                    <b>{{ $label }}</b>
                    @foreach (['game' => 'Game ID', 'class' => 'Class ID'] as $part => $title)
                        <label>{{ $title }}<input type="number" min="1" class="form-control" name="curseforge[{{ $type }}_{{ $part }}]" value="{{ $curseforge[$type . '_' . $part] }}"></label>
                    @endforeach
                </div>
            @endforeach
        </details>
        <h3>Server Importer</h3>
        <div class="ax-fields">
            <label>Allowed SFTP ports, separated by commas<input type="text" class="form-control" name="import_ports" required value="{{ old('import_ports', $config['import_ports']) }}"></label>
        </div>
        <h3>Recycle Bin</h3>
        <div class="ax-fields">
            <label>Keep deleted files (days)<input type="number" class="form-control" name="bin_days" min="1" max="90" required value="{{ old('bin_days', $config['bin_days']) }}"></label>
            <label>Delete at once, one pattern per line<textarea class="form-control" name="bin_skip" rows="3" maxlength="2000" placeholder="*.log&#10;cache/*">{{ old('bin_skip', $config['bin_skip']) }}</textarea></label>
        </div>
        <h3>Built-in server types</h3>
        <p class="ax-help">Offered in the Version Changer.</p>
        <div class="ax-grid">
            @foreach ($builtin as $name)
                <label class="ax-item"><input type="checkbox" name="on[]" value="{{ $name }}" {{ in_array($name, $config['off']) ? '' : 'checked' }}><span>{{ $name }}</span></label>
            @endforeach
        </div>
    </section>

    <section id="ax-access">
        <header><h2>Server access</h2><p>Pick a feature, then tick the nests or eggs that get it.</p></header>
        @php
            $targets = \Pterodactyl\Http\Controllers\Admin\SmokepaneController::targets();
            $icons = ['startup' => 'terminal', 'plugins' => 'plug', 'mods' => 'flask', 'modpacks' => 'cubes', 'versions' => 'code-fork', 'addons' => 'puzzle-piece'];
            $pickers = ['startup' => ['Startup editing', 'startupnests[]', 'startupeggs[]', $config['startupnests'], $config['startupeggs'], 'Nothing ticked: every egg is allowed. Editing must also be on under Features.', 'All eggs']];
            foreach (\Pterodactyl\Http\Controllers\Admin\SmokepaneController::INSTALLERS as $key => $label) {
                $pickers[$key] = [$label, "targets[$key][nests][]", "targets[$key][eggs][]", $targets[$key]['nests'], $targets[$key]['eggs'], 'Nothing ticked: it appears on no server.', 'None'];
            }
        @endphp
        <div class="ax-picker">
            <div class="ax-features" role="group" aria-label="Feature">
                @foreach ($pickers as $key => $p)
                    <button type="button" data-pick="{{ $key }}" aria-pressed="{{ $loop->first ? 'true' : 'false' }}">
                        <i class="fa fa-{{ $icons[$key] ?? 'cube' }}" aria-hidden="true"></i><span>{{ $p[0] }}</span><em></em>
                    </button>
                @endforeach
            </div>
            <div class="ax-panes">
                <div class="ax-search"><i class="fa fa-search" aria-hidden="true"></i><input type="search" class="form-control" id="ax-find" placeholder="Find a nest or egg" aria-label="Find a nest or egg" autocomplete="off"></div>
                @foreach ($pickers as $key => [$label, $nestName, $eggName, $onNests, $onEggs, $hint, $empty])
                    <div class="ax-pane" data-pane="{{ $key }}" data-empty="{{ $empty }}" {{ $loop->first ? '' : 'hidden' }}>
                        <p class="ax-help">{{ $hint }}</p>
                        @foreach ($nests as $nest)
                            <fieldset class="ax-nest" data-name="{{ strtolower($nest->name) }}">
                                <legend class="sr-only">{{ $label }}: {{ $nest->name }}</legend>
                                <label class="ax-item ax-whole"><input type="checkbox" name="{{ $nestName }}" value="{{ $nest->id }}" {{ in_array($nest->id, $onNests) ? 'checked' : '' }}><span>{{ $nest->name }}</span><small>Whole nest</small></label>
                                <div class="ax-grid">
                                    @foreach ($nest->eggs as $egg)
                                        <label class="ax-item ax-egg" data-name="{{ strtolower($egg->name) }}"><input type="checkbox" name="{{ $eggName }}" value="{{ $egg->id }}" {{ in_array($egg->id, $onEggs) ? 'checked' : '' }}><span>{{ $egg->name }}</span></label>
                                    @endforeach
                                </div>
                            </fieldset>
                        @endforeach
                    </div>
                @endforeach
                <p class="ax-help" id="ax-nomatch" hidden>No nest or egg matches.</p>
            </div>
        </div>
    </section>

    <section id="ax-versions">
        <header><h2>Your versions</h2><p>Your own software in the Version Changer. Paste as many versions as you like, one per line.</p></header>
        @php
            $software = [];
            foreach ($config['custom'] as $item) {
                $key = $item['name'] ?? '';
                $software[$key] ??= ['name' => $key, 'tag' => $item['tag'] ?? '', 'text' => $item['text'] ?? '', 'icon' => $item['icon'] ?? '', 'versions' => ''];
                $software[$key]['versions'] .= ($item['version'] ?? '') . ' ' . ($item['url'] ?? '') . "\n";
            }
        @endphp
        <div id="ax-rows">
            @foreach (old('software', array_values($software)) as $i => $row)
                <div class="ax-version">
                    <input class="form-control" name="software[{{ $i }}][name]" value="{{ $row['name'] ?? '' }}" placeholder="Software name" aria-label="Software name" maxlength="30">
                    <input class="form-control" name="software[{{ $i }}][tag]" value="{{ $row['tag'] ?? '' }}" placeholder="Tag, e.g. Plugins (default: Custom)" aria-label="Tag" maxlength="20">
                    <input class="form-control ax-wide" name="software[{{ $i }}][text]" value="{{ $row['text'] ?? '' }}" placeholder="Description (optional)" aria-label="Description" maxlength="240">
                    <textarea class="form-control ax-wide" name="software[{{ $i }}][versions]" rows="5" spellcheck="false" aria-label="Versions, one per line" placeholder="One per line:&#10;1.21.4 https://example.com/server.jar&#10;https://example.com/server-1.21.5.jar">{{ $row['versions'] ?? '' }}</textarea>
                    <input class="form-control ax-wide" name="software[{{ $i }}][icon]" value="{{ $row['icon'] ?? '' }}" placeholder="Logo URL (optional)" aria-label="Logo URL">
                    <input type="file" name="software[{{ $i }}][file]" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload logo">
                    <button type="button" class="ax-remove" data-remove><i class="fa fa-trash" aria-hidden="true"></i> Remove</button>
                </div>
            @endforeach
        </div>
        <p class="ax-help ax-empty">No custom software yet.</p>
        <button type="button" class="btn btn-default" id="ax-add"><i class="fa fa-plus" aria-hidden="true"></i> Add software</button>
        <template id="ax-template">
            <div class="ax-version">
                    <input class="form-control" name="software[__i][name]" placeholder="Software name" aria-label="Software name" maxlength="30">
                    <input class="form-control" name="software[__i][tag]" placeholder="Tag, e.g. Plugins (default: Custom)" aria-label="Tag" maxlength="20">
                    <input class="form-control ax-wide" name="software[__i][text]" placeholder="Description (optional)" aria-label="Description" maxlength="240">
                    <textarea class="form-control ax-wide" name="software[__i][versions]" rows="5" spellcheck="false" aria-label="Versions, one per line" placeholder="One per line:&#10;1.21.4 https://example.com/server.jar&#10;https://example.com/server-1.21.5.jar"></textarea>
                    <input class="form-control ax-wide" name="software[__i][icon]" placeholder="Logo URL (optional)" aria-label="Logo URL">
                    <input type="file" name="software[__i][file]" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload logo">
                    <button type="button" class="ax-remove" data-remove><i class="fa fa-trash" aria-hidden="true"></i> Remove</button>
                </div>
        </template>
    </section>

    <section id="ax-signin">
        <header><h2>Sign-in</h2><p>Let people use an outside account. It only signs in users who linked that account under Account. Accounts with two-factor authentication keep using their password.</p></header>
        @foreach ($providers as $id => $preset)
            @php $row = $sso[$id] ?? []; @endphp
            <details {{ !empty($row['enabled']) ? 'open' : '' }}>
                <summary><b><i class="fa fa-{{ ['google' => 'google', 'github' => 'github', 'discord' => 'comments'][$id] ?? 'key' }} fa-fw" aria-hidden="true"></i> {{ $preset['label'] }}</b><em>{{ !empty($row['enabled']) ? 'On' : 'Off' }}</em></summary>
                <label class="ax-toggle">
                    <span><b>Show on the login page</b><small>Needs a client ID and secret.</small></span>
                    <input type="checkbox" role="switch" name="sso[{{ $id }}][enabled]" value="1" {{ !empty($row['enabled']) ? 'checked' : '' }}>
                </label>
                <div class="ax-fields">
                    <label>Redirect URL to register with the provider
                        <input class="form-control" readonly value="{{ \Pterodactyl\Services\Smokepane\Sso::redirectUri($id) }}" onfocus="this.select()">
                    </label>
                    <label>Client ID<input class="form-control" name="sso[{{ $id }}][client_id]" value="{{ $row['client_id'] ?? '' }}" autocomplete="off"></label>
                    <label>Client secret<input class="form-control" type="password" name="sso[{{ $id }}][secret]" placeholder="{{ !empty($row['secret']) ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password"></label>
                    @if ($id === 'oidc')
                        @foreach (['name' => 'Button name', 'authorize' => 'Authorization URL', 'token' => 'Token URL', 'userinfo' => 'User info URL'] as $field => $label)
                            <label>{{ $label }}<input class="form-control" name="sso[oidc][{{ $field }}]" value="{{ $row[$field] ?? '' }}"></label>
                        @endforeach
                    @endif
                </div>
            </details>
        @endforeach
    </section>

    <section id="ax-security">
        <header><h2>Security and sign-up</h2><p>A bot check on the login, sign-up and password reset forms. Create a widget for this domain in the Cloudflare dashboard. It does not cover outside sign-in providers.</p></header>
        <label class="ax-toggle">
            <span><b>Require the check</b><small>Needs a site key and secret key. Test sign-in in a private window before you sign out.</small></span>
            <input type="checkbox" role="switch" name="turnstile[enabled]" value="1" {{ old('_token') ? (old('turnstile.enabled') ? 'checked' : '') : ($turnstile['enabled'] ? 'checked' : '') }}>
        </label>
        <div class="ax-fields">
            <label>Site key<input class="form-control" name="turnstile[site]" value="{{ old('turnstile.site', $turnstile['site']) }}" autocomplete="off" spellcheck="false" maxlength="100"></label>
            <label>Secret key<input class="form-control" type="password" name="turnstile[secret]" placeholder="{{ $turnstile['secret'] ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password" maxlength="200"></label>
        </div>
        <label class="ax-toggle">
            <span><b>User registration</b><small>Adds “Create an account” to the login page. New users set their password from an emailed link, so mail must be set up.</small></span>
            <input type="checkbox" role="switch" name="registration" value="1" {{ old('_token') ? (old('registration') ? 'checked' : '') : (!empty($config['registration']) ? 'checked' : '') }}>
        </label>
        <div class="ax-fields">
            <label>Paymenter sign-up page (optional)<input class="form-control" type="url" name="signup_url" value="{{ old('signup_url', $config['signup_url'] ?? '') }}" placeholder="https://billing.example.com/register" maxlength="255"></label>
        </div>
    </section>
    <section id="ax-lowres">
        <header><h2>Low resources</h2><p>A warning bar on the pages of a server that is nearly out of memory, disk or CPU. Users can dismiss it.</p></header>
        <label class="ax-toggle">
            <span><b>Show the warning</b><small>0% turns a single check off. Unlimited resources are never checked.</small></span>
            <input type="checkbox" role="switch" name="lowres[enabled]" value="1" {{ old('_token') ? (old('lowres.enabled') ? 'checked' : '') : ($config['lowres']['enabled'] ? 'checked' : '') }}>
        </label>
        <div class="ax-fields">
            <label>Memory warning at (%)<input class="form-control" type="number" name="lowres[memory]" min="0" max="100" required value="{{ old('lowres.memory', $config['lowres']['memory']) }}"></label>
            <label>Disk warning at (%)<input class="form-control" type="number" name="lowres[disk]" min="0" max="100" required value="{{ old('lowres.disk', $config['lowres']['disk']) }}"></label>
            <label>CPU warning at (%)<input class="form-control" type="number" name="lowres[cpu]" min="0" max="100" required value="{{ old('lowres.cpu', $config['lowres']['cpu']) }}"></label>
            <label>Title<input class="form-control" name="lowres[title]" maxlength="80" placeholder="This server is running low on" value="{{ old('lowres.title', $config['lowres']['title']) }}"></label>
            <label>Message<textarea class="form-control" name="lowres[message]" maxlength="500" rows="3" placeholder="Free up space or ask for more resources.">{{ old('lowres.message', $config['lowres']['message']) }}</textarea></label>
        </div>
    </section>
    <section id="ax-subdomains">
        <header><h2>Subdomains</h2><p>Users give their server a name on your domain. Needs a Cloudflare API token with Zone Read and DNS Edit for those domains. Domains ending in .devs.surf use a devs.surf token instead. dynv6 zones use a dynv6 HTTP token.</p></header>
        <label class="ax-toggle">
            <span><b>Allow subdomains</b><small>Shows the Subdomains page. Creating names needs a token and at least one domain.</small></span>
            <input type="checkbox" role="switch" name="subdomains[enabled]" value="1" {{ old('_token') ? (old('subdomains.enabled') ? 'checked' : '') : ($subdomains['enabled'] ? 'checked' : '') }}>
        </label>
        <label class="ax-toggle">
            <span><b>Allow custom targets</b><small>Users can point a name at any public IPv4 address or hostname. Administrators always can.</small></span>
            <input type="checkbox" role="switch" name="subdomains[custom]" value="1" {{ old('_token') ? (old('subdomains.custom') ? 'checked' : '') : ($subdomains['custom'] ? 'checked' : '') }}>
        </label>
        <div class="ax-fields">
            <label>Cloudflare API token<input class="form-control" type="password" name="subdomains[token]" placeholder="{{ $subdomains['token'] ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password"></label>
            <label>devs.surf API token<input class="form-control" type="password" name="subdomains[devs_token]" placeholder="{{ $subdomains['devs_token'] ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password"></label>
            <label>dynv6 HTTP token<input class="form-control" type="password" name="subdomains[dynv6_token]" placeholder="{{ $subdomains['dynv6_token'] ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password"></label>
            <label>Domains, one per line<textarea class="form-control" name="subdomains[domains]" rows="3" spellcheck="false">{{ old('subdomains.domains', implode("\n", array_keys($subdomains['domains']))) }}</textarea></label>
            <label>Default subdomains per server<input class="form-control" type="number" name="subdomains[limit]" min="0" max="100" value="{{ old('subdomains.limit', $subdomains['limit']) }}"></label>
        </div>
    </section>
    @if (\Pterodactyl\Services\Smokepane\Roles::of(Auth::user()) === null)
    @php($pma = \Pterodactyl\Services\Smokepane\PhpMyAdmin::config())
    <section id="ax-phpmyadmin">
        <input type="hidden" name="pma_form" value="1">
        <header><h2>phpMyAdmin</h2><p>Adds a button on each server database that signs in to your own phpMyAdmin.</p></header>
        <label class="ax-toggle">
            <span><b>Allow phpMyAdmin</b><small>Off by default.</small></span>
            <input type="checkbox" role="switch" name="pma_enabled" value="1" {{ (old('_token') ? old('pma_enabled') : $pma['enabled']) ? 'checked' : '' }}>
        </label>
        <div class="pma-field">
            <label for="pma-url">phpMyAdmin address</label>
            <input id="pma-url" class="form-control" type="url" name="pma_url" value="{{ old('pma_url', $pma['url']) }}" placeholder="https://pma.example.com" maxlength="255" aria-describedby="pma-url-help">
            <small id="pma-url-help">The folder phpMyAdmin is served from. Required when turned on.</small>
        </div>
        <div class="pma-field">
            <label for="pma-secret">Sign-on secret</label>
            @if ($pma['secret'])
                <div class="pma-join">
                    <input id="pma-secret" class="form-control pma-mono" value="{{ $pma['secret'] }}" readonly onfocus="this.select()">
                    <button type="button" class="btn" data-copy="pma-secret" aria-live="polite"><i class="fa fa-copy" aria-hidden="true"></i> <span>Copy</span></button>
                </div>
                <label class="ax-check"><input type="checkbox" name="pma_regenerate" value="1"> Make a new secret when saving</label>
                <small>A new secret must also go into <code>smokepane-config.php</code>.</small>
            @else
                <small id="pma-secret">Created the first time you save.</small>
            @endif
        </div>
        <details class="pma-guide">
            <summary><span><b>Setup guide</b><small>Four steps on the phpMyAdmin server.</small></span><i class="fa fa-chevron-down" aria-hidden="true"></i></summary>
            <ol>
                <li>
                    <b>Install phpMyAdmin</b>
                    <p>Use version 5.2 or newer, over HTTPS, on a web server that can reach your database hosts.</p>
                </li>
                <li>
                    <b>Add the sign-on script</b>
                    <p>Copy <code>smokepane-signon.php</code> from the theme's <code>phpmyadmin</code> folder into the phpMyAdmin folder.</p>
                </li>
                <li>
                    <b>Create <code>smokepane-config.php</code> next to it</b>
                    @unless ($pma['secret'])<p>Save this page first to fill in the secret.</p>@endunless
                    <div class="pma-code">
                        <button type="button" class="btn btn-sm" data-copy="pma-config" aria-label="Copy smokepane-config.php" aria-live="polite"><i class="fa fa-copy" aria-hidden="true"></i> <span>Copy</span></button>
<pre id="pma-config">&lt;?php

return [
    'panel' => '{{ rtrim(config('app.url'), '/') }}',
    'secret' => '{{ $pma['secret'] ?: 'paste-the-secret-here' }}',
];</pre>
                    </div>
                </li>
                <li>
                    <b>Edit <code>config.inc.php</code></b>
                    <p>Replace the server block with this.</p>
                    <div class="pma-code">
                        <button type="button" class="btn btn-sm" data-copy="pma-server" aria-label="Copy the server block" aria-live="polite"><i class="fa fa-copy" aria-hidden="true"></i> <span>Copy</span></button>
<pre id="pma-server">$i = 1;
$cfg['Servers'][$i]['auth_type'] = 'signon';
$cfg['Servers'][$i]['SignonSession'] = 'SmokepaneSignon';
$cfg['Servers'][$i]['SignonURL'] = 'smokepane-signon.php';
$cfg['Servers'][$i]['LogoutURL'] = '{{ rtrim(config('app.url'), '/') }}';
$cfg['Servers'][$i]['AllowNoPassword'] = false;
$cfg['Servers'][$i]['AllowRoot'] = false;</pre>
                    </div>
                </li>
            </ol>
        </details>
    </section>
    @endif
    <div class="ax-save">
        <span id="ax-state" aria-live="polite">Changes apply when you save.</span>
        <button type="submit" class="btn btn-primary"><i class="fa fa-check" aria-hidden="true"></i> Save changes</button>
    </div>
</form>
@include('admin.smokepane-style')
<script>
    (function () {
        var form = document.querySelector('.ax'), rows = document.getElementById('ax-rows'), next = Date.now();
        // Whitespace would stop :empty from matching.
        if (!rows.children.length) rows.textContent = '';
        function dirty() { document.getElementById('ax-state').textContent = 'You have unsaved changes.'; }
        form.addEventListener('input', function (e) { if (e.target.name) dirty(); });
        form.addEventListener('click', function (e) {
            var button = e.target.closest('[data-copy]');
            if (!button) return;
            var source = document.getElementById(button.dataset.copy), label = button.querySelector('span');
            function done(text) {
                label.textContent = text;
                setTimeout(function () { label.textContent = 'Copy'; }, 2000);
            }
            // The clipboard API only exists over HTTPS, so fall back to selecting the text.
            function select() {
                var range = document.createRange(), selection = window.getSelection();
                if (source.select) source.select();
                else { range.selectNodeContents(source); selection.removeAllRanges(); selection.addRange(range); }
                done(document.execCommand('copy') ? 'Copied' : 'Press Ctrl+C');
            }
            if (!navigator.clipboard) return select();
            navigator.clipboard.writeText(source.value || source.textContent).then(function () { done('Copied'); }, select);
        });
        document.getElementById('ax-add').addEventListener('click', function () {
            rows.insertAdjacentHTML('beforeend', document.getElementById('ax-template').innerHTML.replace(/__i/g, next++));
            rows.lastElementChild.querySelector('input').focus();
            dirty();
        });
        rows.addEventListener('click', function (e) {
            if (!e.target.closest('[data-remove]')) return;
            e.target.closest('.ax-version').remove();
            if (!rows.children.length) rows.textContent = '';
            dirty();
        });
        form.addEventListener('change', function (e) {
            if (e.target.type !== 'file' || !e.target.files[0]) return;
            var file = e.target.files[0];
            e.target.setCustomValidity(file.size > 1048576 ? 'Image must be 1 MB or smaller.' : '');
            if (!e.target.reportValidity()) return;
            if (e.target.id === 'ax-file') document.getElementById('ax-preview').src = URL.createObjectURL(file);
        });

        var links = [].slice.call(form.querySelectorAll('.ax-nav a')), panels = [].slice.call(form.querySelectorAll(':scope > section'));
        function show(id) {
            if (!panels.some(function (p) { return p.id === id; })) id = panels[0].id;
            panels.forEach(function (p) { p.classList.toggle('is-open', p.id === id); });
            links.forEach(function (a) {
                if (a.hash === '#' + id) a.setAttribute('aria-current', 'page'); else a.removeAttribute('aria-current');
            });
            try { sessionStorage.setItem('ax-tab', id); } catch (e) {}
        }
        form.querySelector('.ax-nav').addEventListener('click', function (e) {
            var a = e.target.closest('a');
            if (!a) return;
            e.preventDefault();
            history.replaceState(null, '', a.hash);
            show(a.hash.slice(1));
        });
        // A field the browser rejects may sit in a closed tab.
        form.addEventListener('invalid', function (e) {
            var panel = e.target.closest('section'), fold = e.target.closest('details');
            if (fold) fold.open = true;
            if (panel) show(panel.id);
        }, true);
        var saved = '';
        try { saved = sessionStorage.getItem('ax-tab'); } catch (e) {}
        form.classList.add('js');
        show(location.hash.slice(1) || saved);

        var panes = [].slice.call(form.querySelectorAll('.ax-pane')), find = document.getElementById('ax-find');
        function count() {
            panes.forEach(function (pane) {
                var nests = pane.querySelectorAll('.ax-whole input:checked').length;
                var eggs = [].filter.call(pane.querySelectorAll('.ax-egg input:checked'), function (input) {
                    return !input.closest('.ax-nest').querySelector('.ax-whole input').checked;
                }).length;
                var parts = [];
                if (nests) parts.push(nests + (nests === 1 ? ' nest' : ' nests'));
                if (eggs) parts.push(eggs + (eggs === 1 ? ' egg' : ' eggs'));
                form.querySelector('[data-pick="' + pane.dataset.pane + '"] em').textContent = parts.join(', ') || pane.dataset.empty;
            });
        }
        function filter() {
            var q = find.value.trim().toLowerCase(), found = false;
            panes.forEach(function (pane) {
                pane.querySelectorAll('.ax-nest').forEach(function (nest) {
                    var all = nest.dataset.name.indexOf(q) > -1, any = all;
                    nest.querySelectorAll('.ax-egg').forEach(function (egg) {
                        var match = all || egg.dataset.name.indexOf(q) > -1;
                        egg.hidden = !match;
                        any = any || match;
                    });
                    nest.hidden = !any;
                    if (any && !pane.hidden) found = true;
                });
            });
            document.getElementById('ax-nomatch').hidden = found || !q;
        }
        form.querySelector('.ax-features').addEventListener('click', function (e) {
            var button = e.target.closest('[data-pick]');
            if (!button) return;
            panes.forEach(function (pane) { pane.hidden = pane.dataset.pane !== button.dataset.pick; });
            this.querySelectorAll('button').forEach(function (b) { b.setAttribute('aria-pressed', b === button); });
            filter();
        });
        find.addEventListener('input', filter);
        // Enter in the search box must not save the page.
        find.addEventListener('keydown', function (e) { if (e.key === 'Enter') e.preventDefault(); });
        form.addEventListener('change', count);
        count();
    })();
</script>
@endsection
