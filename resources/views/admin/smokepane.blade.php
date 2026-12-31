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
        @foreach (['brand' => 'Branding', 'installers' => 'Installers', 'versions' => 'Your versions', 'signin' => 'Sign-in', 'security' => 'Security', 'subdomains' => 'Subdomains'] as $id => $label)
            <a href="#ax-{{ $id }}">{{ $label }}</a>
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
        <header><h2>Installers</h2><p>What users can install and change on their own servers.</p></header>
        <div class="ax-toggles">
        @foreach (['plugins' => ['Plugin Installer', 'Browse and add plugins.'], 'modpacks' => ['Modpack Installer', 'Install a whole modpack.'], 'bin' => ['Recycle Bin', 'Deleted files are kept for 3 days, hidden from the file manager and SFTP. They still use disk space. Restart Wings once after installing.'], 'wiper' => ['Server Wiper', 'Users can schedule file wipes, egg reinstalls and version installs.'], 'players' => ['Player Manager', 'Online players, inventories and moderation.'], 'importer' => ['Server Importer', 'Copy files from another host over SFTP or an archive link.'], 'versions' => ['Version Changer', 'Switch server software and version.'], 'eggchange' => ['Egg switching', 'Users can move a server to another egg in the same nest.'], 'startup' => ['Startup command editing', 'Users can run any command in their server’s container. Needs the startup.update permission.']] as $key => [$label, $help])
            <label class="ax-toggle">
                <span><b>{{ $label }}</b><small>{{ $help }}</small></span>
                <input type="checkbox" role="switch" name="{{ $key }}" value="1" {{ $config[$key] ? 'checked' : '' }}>
            </label>
        @endforeach
        </div>
        <h3>Which servers get each installer</h3>
        <p class="ax-help">Tick whole nests or single eggs. An installer with nothing ticked appears on no server.</p>
        @php $targets = \Pterodactyl\Http\Controllers\Admin\SmokepaneController::targets(); @endphp
        @foreach (\Pterodactyl\Http\Controllers\Admin\SmokepaneController::INSTALLERS as $key => $label)
            <details>
                <summary><b>{{ $label }}</b><em>{{ count($targets[$key]['nests']) }} nests, {{ count($targets[$key]['eggs']) }} eggs</em></summary>
                @foreach ($nests as $nest)
                    <p class="ax-help">{{ $nest->name }}</p>
                    <div class="ax-chips ax-pick">
                        <label><input type="checkbox" name="targets[{{ $key }}][nests][]" value="{{ $nest->id }}" {{ in_array($nest->id, $targets[$key]['nests']) ? 'checked' : '' }}><span>Whole nest</span></label>
                        @foreach ($nest->eggs as $egg)
                            <label><input type="checkbox" name="targets[{{ $key }}][eggs][]" value="{{ $egg->id }}" {{ in_array($egg->id, $targets[$key]['eggs']) ? 'checked' : '' }}><span>{{ $egg->name }}</span></label>
                        @endforeach
                    </div>
                @endforeach
            </details>
        @endforeach
        <h3>Where startup commands can be edited</h3>
        <p class="ax-help">Tick whole nests or single eggs. With nothing ticked, every egg is allowed. Editing must be switched on above.</p>
        @foreach ($nests as $nest)
            <details {{ in_array($nest->id, $config['startupnests']) || $nest->eggs->pluck('id')->intersect($config['startupeggs'])->isNotEmpty() ? 'open' : '' }}>
                <summary><b>{{ $nest->name }}</b><em>{{ $nest->eggs->count() }} {{ $nest->eggs->count() === 1 ? 'egg' : 'eggs' }}</em></summary>
                <div class="ax-chips ax-pick">
                    <label><input type="checkbox" name="startupnests[]" value="{{ $nest->id }}" {{ in_array($nest->id, $config['startupnests']) ? 'checked' : '' }}><span>Whole nest</span></label>
                    @foreach ($nest->eggs as $egg)
                        <label><input type="checkbox" name="startupeggs[]" value="{{ $egg->id }}" {{ in_array($egg->id, $config['startupeggs']) ? 'checked' : '' }}><span>{{ $egg->name }}</span></label>
                    @endforeach
                </div>
            </details>
        @endforeach
        <h3>Built-in server types</h3>
        <div class="ax-chips">
            @foreach ($builtin as $name)
                <label><input type="checkbox" name="on[]" value="{{ $name }}" {{ in_array($name, $config['off']) ? '' : 'checked' }}><span>{{ $name }}</span></label>
            @endforeach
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
                    <button type="button" class="btn btn-danger btn-sm" data-remove>Remove</button>
                </div>
            @endforeach
        </div>
        <p class="ax-help ax-empty">No custom software yet.</p>
        <button type="button" class="btn btn-default" id="ax-add">Add software</button>
        <template id="ax-template">
            <div class="ax-version">
                    <input class="form-control" name="software[__i][name]" placeholder="Software name" aria-label="Software name" maxlength="30">
                    <input class="form-control" name="software[__i][tag]" placeholder="Tag, e.g. Plugins (default: Custom)" aria-label="Tag" maxlength="20">
                    <input class="form-control ax-wide" name="software[__i][text]" placeholder="Description (optional)" aria-label="Description" maxlength="240">
                    <textarea class="form-control ax-wide" name="software[__i][versions]" rows="5" spellcheck="false" aria-label="Versions, one per line" placeholder="One per line:&#10;1.21.4 https://example.com/server.jar&#10;https://example.com/server-1.21.5.jar"></textarea>
                    <input class="form-control ax-wide" name="software[__i][icon]" placeholder="Logo URL (optional)" aria-label="Logo URL">
                    <input type="file" name="software[__i][file]" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload logo">
                    <button type="button" class="btn btn-danger btn-sm" data-remove>Remove</button>
                </div>
        </template>
    </section>

    <section id="ax-signin">
        <header><h2>Sign-in</h2><p>Let people use an outside account. It only signs in an existing user with the same verified email. Accounts with two-factor authentication keep using their password.</p></header>
        @foreach ($providers as $id => $preset)
            @php $row = $sso[$id] ?? []; @endphp
            <details {{ !empty($row['enabled']) ? 'open' : '' }}>
                <summary><b>{{ $preset['label'] }}</b><em>{{ !empty($row['enabled']) ? 'On' : 'Off' }}</em></summary>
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
        <header><h2>Cloudflare Turnstile</h2><p>A bot check on the login and password reset forms. Create a widget for this domain in the Cloudflare dashboard. It does not cover outside sign-in providers.</p></header>
        <label class="ax-toggle">
            <span><b>Require the check</b><small>Needs a site key and secret key. Test sign-in in a private window before you sign out.</small></span>
            <input type="checkbox" role="switch" name="turnstile[enabled]" value="1" {{ old('_token') ? (old('turnstile.enabled') ? 'checked' : '') : ($turnstile['enabled'] ? 'checked' : '') }}>
        </label>
        <div class="ax-fields">
            <label>Site key<input class="form-control" name="turnstile[site]" value="{{ old('turnstile.site', $turnstile['site']) }}" autocomplete="off" spellcheck="false" maxlength="100"></label>
            <label>Secret key<input class="form-control" type="password" name="turnstile[secret]" placeholder="{{ $turnstile['secret'] ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password" maxlength="200"></label>
        </div>
    </section>
    <section id="ax-subdomains">
        <header><h2>Subdomains</h2><p>Users give their server a name on your domain. Needs a Cloudflare API token with Zone Read and DNS Edit for those domains.</p></header>
        <label class="ax-toggle">
            <span><b>Allow subdomains</b><small>Shows the Subdomains page. Creating names needs a token and at least one domain.</small></span>
            <input type="checkbox" role="switch" name="subdomains[enabled]" value="1" {{ old('_token') ? (old('subdomains.enabled') ? 'checked' : '') : ($subdomains['enabled'] ? 'checked' : '') }}>
        </label>
        <div class="ax-fields">
            <label>API token<input class="form-control" type="password" name="subdomains[token]" placeholder="{{ $subdomains['token'] ? 'Saved. Leave empty to keep it.' : '' }}" autocomplete="new-password"></label>
            <label>Domains, one per line<textarea class="form-control" name="subdomains[domains]" rows="3" spellcheck="false">{{ old('subdomains.domains', implode("\n", array_keys($subdomains['domains']))) }}</textarea></label>
            <label>Default subdomains per server<input class="form-control" type="number" name="subdomains[limit]" min="0" max="100" value="{{ old('subdomains.limit', $subdomains['limit']) }}"></label>
        </div>
    </section>
    <div class="ax-save">
        <span id="ax-state" aria-live="polite">Changes apply when you save.</span>
        <button type="submit" class="btn btn-primary">Save changes</button>
    </div>
</form>
@include('admin.smokepane-style')
<script>
    (function () {
        var form = document.querySelector('.ax'), rows = document.getElementById('ax-rows'), next = Date.now();
        // Whitespace would stop :empty from matching.
        if (!rows.children.length) rows.textContent = '';
        function dirty() { document.getElementById('ax-state').textContent = 'You have unsaved changes.'; }
        form.addEventListener('input', dirty);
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
    })();
</script>
@endsection
