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
        @foreach (['brand' => 'Branding', 'installers' => 'Installers', 'versions' => 'Your versions', 'signin' => 'Sign-in', 'security' => 'Security'] as $id => $label)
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
        @foreach (['plugins' => ['Plugin Installer', 'Browse and add plugins.'], 'modpacks' => ['Modpack Installer', 'Install a whole modpack.'], 'versions' => ['Version Changer', 'Switch server software and version.'], 'eggchange' => ['Egg switching', 'Users can move a server to another egg in the same nest.'], 'startup' => ['Startup command editing', 'Users can run any command in their server’s container. Needs the startup.update permission.']] as $key => [$label, $help])
            <label class="ax-toggle">
                <span><b>{{ $label }}</b><small>{{ $help }}</small></span>
                <input type="checkbox" role="switch" name="{{ $key }}" value="1" {{ $config[$key] ? 'checked' : '' }}>
            </label>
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
            @php($row = $sso[$id] ?? [])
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
    <div class="ax-save">
        <span id="ax-state" aria-live="polite">Changes apply when you save.</span>
        <button type="submit" class="btn btn-primary">Save changes</button>
    </div>
</form>
<style>
    .ax { max-width: 760px; }
    .ax-nav { display: flex; flex-wrap: wrap; gap: 4px 20px; margin-bottom: 8px; }
    .ax-nav a { color: var(--mute); padding: 8px 0; }
    .ax-nav a:hover { color: var(--bone); }
    .ax section { padding: 32px 0; border-top: 1px solid var(--line); scroll-margin-top: 16px; }
    .ax h2 { margin: 0 0 4px; font-size: 20px; }
    .ax h3 { margin: 24px 0 10px; font-size: 14px; }
    .ax header { margin-bottom: 18px; }
    .ax header p, .ax-help, .ax small { color: var(--mute); max-width: 65ch; margin: 0; }
    .ax label { font-weight: 500; margin: 0; }
    .ax-row { display: flex; gap: 20px; align-items: flex-start; flex-wrap: wrap; }
    .ax-grow { flex: 1; min-width: 220px; }
    .ax-logo { width: 72px; height: 72px; object-fit: contain; padding: 10px; border: 1px solid var(--line); border-radius: var(--r-row); background: var(--panel); }
    .ax-check { display: flex; gap: 8px; margin-top: 12px !important; }
    .ax-toggle { display: flex !important; justify-content: space-between; align-items: center; gap: 16px; padding: 12px 0; cursor: pointer; }
    .ax-toggle span { display: grid; gap: 2px; }
    .ax input[role=switch] { appearance: none; flex: none; width: 40px; height: 24px; margin: 0; border-radius: 99px; background: rgb(255 255 255 / .12); position: relative; cursor: pointer; transition: background .2s; }
    .ax input[role=switch]::after { content: ''; position: absolute; top: 3px; left: 3px; width: 18px; height: 18px; border-radius: 50%; background: var(--bone); transition: transform .2s cubic-bezier(.16, 1, .3, 1); }
    .ax input[role=switch]:checked { background: #16a34a; }
    .ax input[role=switch]:checked::after { transform: translateX(16px); }
    .ax-chips { display: flex; flex-wrap: wrap; gap: 8px; }
    .ax-pick { padding-bottom: 16px; }
    .ax-chips input { position: absolute; opacity: 0; }
    .ax-chips span { display: block; padding: 7px 14px; border: 1px solid var(--line-2); border-radius: 99px; color: var(--mute); cursor: pointer; }
    .ax-chips input:checked + span { background: var(--bone); border-color: var(--bone); color: var(--bg); }
    .ax-chips input:focus-visible + span { outline: 2px solid var(--bone); outline-offset: 2px; }
    .ax-version { display: grid; grid-template-columns: 1fr 1fr; gap: 8px; padding: 0 0 16px; margin-bottom: 16px; border-bottom: 1px solid var(--line); align-items: center; }
    .ax-wide { grid-column: 1 / -1; }
    .ax-version button { justify-self: end; }
    .ax-version input[type=file] { min-width: 0; max-width: 100%; }
    .ax-empty { display: none; margin-bottom: 12px !important; }
    #ax-rows:empty + .ax-empty { display: block; }
    .ax details { border-top: 1px solid var(--line); }
    .ax summary { display: flex; justify-content: space-between; padding: 14px 0; cursor: pointer; }
    .ax summary em { color: var(--mute); font-style: normal; }
    .ax-fields { display: grid; gap: 12px; padding-bottom: 18px; }
    .ax-fields input { margin-top: 6px; }
    .ax-save { position: sticky; bottom: 0; display: flex; justify-content: space-between; align-items: center; gap: 12px; padding: 14px 0 calc(14px + env(safe-area-inset-bottom, 0px)); background: var(--bg); border-top: 1px solid var(--line-2); color: var(--mute); z-index: 5; }
    @media (prefers-reduced-motion: reduce) { .ax input[role=switch], .ax input[role=switch]::after { transition: none; } }
</style>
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
