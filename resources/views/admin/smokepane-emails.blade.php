@extends('layouts.admin')

@section('title')
    Email Templates
@endsection

@section('content-header')
    <h1>Email Templates<small>The HTML and CSS of the panel's emails.</small></h1>
@endsection

@section('content')
@php($canEdit = \Pterodactyl\Services\Smokepane\Roles::can(Auth::user(), 'emails.update'))
<style>
    .em { width: 100%; display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 420px), 1fr)); gap: 16px; align-items: start; }
    .em-card { display: grid; grid-template-columns: minmax(0, 1fr); gap: 12px; min-width: 0; padding: 20px; border: 1px solid var(--line-2); border-radius: 16px; background: var(--panel); }
    .em-wide { grid-column: 1 / -1; }
    .em h2 { margin: 0; font-size: 16px; }
    .em-row { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .em label { margin: 0; }
    .em textarea { font-family: ui-monospace, monospace; font-size: 12px; font-variant-numeric: tabular-nums; tab-size: 2; resize: vertical; }
    .em-gallery { display: grid; grid-template-columns: repeat(auto-fill, minmax(176px, 1fr)); gap: 16px; }
    .em-tile { display: grid; gap: 8px; align-content: start; }
    .em-thumb { position: relative; display: block; width: 100%; height: 190px; overflow: hidden; border: 1px solid var(--line-2); border-radius: 12px; background: #fff; transition: border-color .2s, transform .2s cubic-bezier(.16, 1, .3, 1); }
    .em-thumb:hover { transform: translateY(-2px); border-color: var(--mute); }
    .em-thumb button { position: absolute; inset: 0; width: 100%; border: 0; border-radius: 10px; background: transparent; cursor: pointer; }
    .em-thumb button[aria-pressed="true"] { box-shadow: inset 0 0 0 3px #2563eb; }
    .em-thumb button:focus-visible { outline: 3px solid #2563eb; outline-offset: -3px; }
    .em-thumb iframe { position: absolute; top: 0; left: 50%; width: 600px; height: 640px; margin-left: -300px; border: 0; transform: scale(.3); transform-origin: top center; pointer-events: none; }
    .em-tile .em-row { justify-content: space-between; flex-wrap: nowrap; }
    .em-client { overflow: hidden; border-radius: 10px; background: #fff; color: #202124; font-family: Arial, sans-serif; }
    .em-client > div { padding: 10px 14px; border-bottom: 1px solid #e5e5e5; overflow-wrap: anywhere; }
    .em-client[data-app="outlook"] > div { background: #0f6cbd; color: #fff; }
    .em-client iframe { display: block; width: 100%; height: 560px; margin: 0 auto; border: 0; background: #fff; }
    .em-client[data-width="phone"] iframe { max-width: 375px; }
    @media (prefers-reduced-motion: reduce) { .em-thumb { transition: none; } .em-thumb:hover { transform: none; } }
</style>
@if ($errors->any())
    <div class="alert alert-danger">{{ $errors->first() }}</div>
@endif
<div class="em">
    <section class="em-card em-wide" aria-labelledby="em-gallery-title">
        <h2 id="em-gallery-title">Templates</h2>
        <div class="em-gallery">
            @foreach ($presets as $key => $preset)
                <div class="em-tile">
                    <div class="em-thumb">
                        <iframe sandbox="" tabindex="-1" aria-hidden="true" data-thumb="{{ $key }}"></iframe>
                        <button type="button" data-preview="{{ $key }}" aria-pressed="false" aria-label="Preview {{ $preset['name'] }}"></button>
                    </div>
                    <div class="em-row">
                        <span>{{ $preset['name'] }}</span>
                        @if ($canEdit)
                            <button type="button" class="btn btn-default btn-sm" data-preset="{{ $key }}" aria-label="Use {{ $preset['name'] }}">Use</button>
                        @endif
                    </div>
                </div>
            @endforeach
        </div>
    </section>
    <form class="em-card" method="POST" action="{{ route('admin.smokepane.emails') }}" id="em-form">
        @csrf
        <label class="em-row"><input type="checkbox" name="enabled" value="1" @if (!$canEdit) disabled @endif {{ old('_token', null) ? (old('enabled') ? 'checked' : '') : ($config['enabled'] ? 'checked' : '') }}> Use this template for the panel's emails</label>
        <label for="em-html">HTML</label>
        <textarea id="em-html" name="html" class="form-control" rows="16" spellcheck="false" @if (!$canEdit) readonly @endif>{{ old('html', $config['html']) }}</textarea>
        <label for="em-css">CSS</label>
        <textarea id="em-css" name="css" class="form-control" rows="10" spellcheck="false" @if (!$canEdit) readonly @endif>{{ old('css', $config['css']) }}</textarea>
        <small class="text-muted">Placeholders: {app_name} {app_url} {subject} {greeting} {content} {action_text} {action_url} {outro} {salutation} {year}. Wrap the button in &lt;!--button--&gt; and &lt;!--/button--&gt; to hide it when an email has none.</small>
        @if ($canEdit)
            <div class="em-row">
                <button type="button" class="btn btn-default" id="em-undo" hidden>Undo template change</button>
                <button type="submit" class="btn btn-primary">Save template</button>
                <button type="submit" class="btn btn-default" form="em-test">Send saved version to me</button>
            </div>
        @endif
    </form>
    <div class="em-card">
        <div class="em-row">
            <select class="form-control" id="em-app" aria-label="Email app" style="width:auto">
                <option value="gmail">Gmail</option>
                <option value="outlook">Outlook (Windows desktop)</option>
            </select>
            <select class="form-control" id="em-width" aria-label="Preview width" style="width:auto">
                <option value="desktop">Desktop width</option>
                <option value="phone">Phone width</option>
            </select>
            <select class="form-control" id="em-sample" aria-label="Sample email" style="width:auto">
                <option value="reset">Password reset</option>
                <option value="added">Added to a server</option>
                <option value="plain">No button</option>
            </select>
        </div>
        <div class="em-row">
            <b id="em-showing" role="status"></b>
            <button type="button" class="btn btn-default btn-sm" id="em-draft" hidden>Back to my draft</button>
        </div>
        <div class="em-client" id="em-client">
            <div><b id="em-subject"></b><br><small>{{ config('mail.from.name') }} &lt;{{ config('mail.from.address') }}&gt;</small></div>
            <iframe id="em-frame" sandbox="" title="Email preview"></iframe>
        </div>
        <small class="text-muted" id="em-note" role="status"></small>
    </div>
</div>
<form id="em-test" method="POST" action="{{ route('admin.smokepane.emails.test') }}">@csrf</form>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            var presets = @json($presets), app = @json(config('app.name')), url = @json(config('app.url'));
            var get = function (id) { return document.getElementById(id); };
            var samples = {
                reset: ['Reset Password', ['You are receiving this email because we received a password reset request for your account.'], 'Reset Password', url + '/auth/password/reset/example', ['If you did not request a password reset, no further action is required.']],
                added: ['Added to a server', ['You have been added as a subuser for a server.', 'Server Name: Survival'], 'Visit Server', url + '/server/example', []],
                plain: ['Notice', ['This is an email without a button.'], '', '', ['No action is needed.']]
            };
            var escape = function (s) { var d = document.createElement('div'); d.textContent = s; return d.innerHTML.replace(/"/g, '&quot;'); };
            var paragraphs = function (list) { return list.map(function (l) { return '<p>' + escape(l) + '</p>'; }).join(''); };

            // Approximations of what each app removes or ignores, not the real rendering engines.
            function simulate(doc, client, css) {
                var notes = [];
                doc.querySelectorAll('script,iframe,object,embed,form,link').forEach(function (n) { n.remove(); });
                var style = doc.createElement('style');
                if (client === 'gmail') {
                    css = css.replace(/@import[^;]+;|@font-face\s*{[^}]*}/g, '').replace(/position\s*:[^;}"]+;?/g, '');
                    doc.querySelectorAll('[style]').forEach(function (n) { n.style.removeProperty('position'); });
                    style.textContent = css;
                    notes.push('Gmail drops web fonts and CSS positioning.');
                } else {
                    var ignored = ['border-radius', 'box-shadow', 'max-width', 'opacity', 'position', 'background-image', 'text-shadow', 'animation', 'transition', 'transform'];
                    ignored.forEach(function (p) { css = css.replace(new RegExp('(^|[;{\\s])' + p + '\\s*:[^;}]+;?', 'g'), '$1'); });
                    css = css.replace(/display\s*:\s*(flex|grid)[^;}]*;?/g, '').replace(/linear-gradient\([^;}]*\)/g, 'transparent');
                    doc.querySelectorAll('[style]').forEach(function (n) { ignored.forEach(function (p) { n.style.removeProperty(p); }); });
                    style.textContent = css + ' a,div{padding:0!important} body{font-family:Calibri,Arial,sans-serif}';
                    notes.push('Outlook on Windows ignores rounded corners, shadows, max-width, gradients, background images, flex, grid and padding on links and divs.');
                }
                doc.head.appendChild(style);
                return notes;
            }

            var previewing = null, undo = null;

            function build(template, css, sample, client) {
                var s = samples[sample], html = template;
                if (!s[3]) html = html.replace(/<!--button-->[\s\S]*?<!--\/button-->/g, '');
                var values = { app_name: escape(app), app_url: escape(url), subject: escape(s[0]), greeting: 'Hello!', content: paragraphs(s[1]), action_text: escape(s[2]), action_url: escape(s[3]), outro: paragraphs(s[4]), salutation: 'Regards,<br>' + escape(app), year: new Date().getFullYear() };
                html = html.replace(/\{(\w+)\}/g, function (m, k) { return k in values ? values[k] : m; });
                var doc = new DOMParser().parseFromString(html, 'text/html');
                var own = Array.prototype.map.call(doc.querySelectorAll('style'), function (n) { var t = n.textContent; n.remove(); return t; }).join('\n');
                var notes = simulate(doc, client, own + '\n' + css);
                return { html: '<!DOCTYPE html>' + doc.documentElement.outerHTML, notes: notes, subject: s[0] };
            }

            function draw() {
                var preset = previewing && presets[previewing], client = get('em-app').value;
                var result = build(preset ? preset.html : get('em-html').value, preset ? preset.css : get('em-css').value, get('em-sample').value, client);
                if (client === 'gmail' && new Blob([result.html]).size > 102000) result.notes.push('Gmail clips emails over 102 KB.');
                get('em-frame').srcdoc = result.html;
                get('em-client').dataset.app = client;
                get('em-client').dataset.width = get('em-width').value;
                get('em-subject').textContent = result.subject;
                get('em-note').textContent = 'Simulation. ' + result.notes.join(' ');
                get('em-showing').textContent = preset ? 'Previewing ' + preset.name : 'Previewing your draft';
                get('em-draft').hidden = !preset;
                document.querySelectorAll('[data-preview]').forEach(function (b) { b.setAttribute('aria-pressed', String(b.dataset.preview === previewing)); });
            }

            function thumbs() {
                document.querySelectorAll('[data-thumb]').forEach(function (frame) {
                    var preset = presets[frame.dataset.thumb];
                    frame.srcdoc = build(preset.html, preset.css, 'reset', get('em-app').value).html;
                });
            }

            document.querySelectorAll('[data-preview]').forEach(function (button) {
                button.addEventListener('click', function () { previewing = button.dataset.preview; draw(); });
            });
            get('em-draft').addEventListener('click', function () { previewing = null; draw(); });
            if (get('em-undo')) get('em-undo').addEventListener('click', function () {
                get('em-html').value = undo[0];
                get('em-css').value = undo[1];
                this.hidden = true;
                undo = null;
                previewing = null;
                draw();
            });
            document.querySelectorAll('[data-preset]').forEach(function (button) {
                button.addEventListener('click', function () {
                    var preset = presets[button.dataset.preset];
                    undo = undo || [get('em-html').value, get('em-css').value];
                    get('em-undo').hidden = false;
                    previewing = null;
                    get('em-html').value = preset.html;
                    get('em-css').value = preset.css;
                    draw();
                });
            });
            var timer;
            ['em-html', 'em-css'].forEach(function (id) { get(id).addEventListener('input', function () { previewing = null; clearTimeout(timer); timer = setTimeout(draw, 300); }); });
            get('em-app').addEventListener('change', thumbs);
            ['em-app', 'em-sample', 'em-width'].forEach(function (id) { get(id).addEventListener('change', draw); });
            thumbs();
            draw();
        })();
    </script>
@endsection
