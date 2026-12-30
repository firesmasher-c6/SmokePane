@extends('layouts.admin')

@section('title')
    Panel Appearance
@endsection

@section('content-header')
    <h1>Panel Appearance<small>Colors, shape, type and background of the user panel.</small></h1>
@endsection

@section('content')
@php $A = \Pterodactyl\Services\Smokepane\Appearance::class; @endphp
@include('admin.smokepane-style')
<style>
    .ax { max-width: 1200px; }
    .ap { display: grid; gap: 20px; grid-template-columns: minmax(0, 1fr); align-items: start; }
    @media (min-width: 1100px) { .ap { grid-template-columns: minmax(0, 1fr) 340px; } .ap-preview { position: sticky; top: 16px; } }
    .ap-grid { display: grid; gap: 14px; grid-template-columns: repeat(auto-fit, minmax(190px, 1fr)); margin-bottom: 20px; }
    .ap-grid label { display: grid; gap: 6px; }
    .ap input[type=color] { width: 100%; height: 44px; padding: 4px; background: transparent; border: 1px solid rgb(255 255 255 / .15); border-radius: 10px; cursor: pointer; }
    .ap input[type=range] { width: 100%; min-height: 32px; }
    .ap-presets { display: flex; flex-wrap: wrap; gap: 8px; }
    .ap-mock { border: 1px solid rgb(255 255 255 / .12); border-radius: 16px; overflow: hidden; display: grid; grid-template-columns: 72px 1fr; min-height: 260px; background: var(--bg-p); color: var(--text-p); }
    .ap-mock aside { background: var(--side-p); border-right: 1px solid rgb(255 255 255 / .08); padding: 12px; }
    .ap-mock aside i { display: block; height: 8px; margin-bottom: 12px; border-radius: 4px; background: var(--mute-p); opacity: .5; }
    .ap-mock aside i:first-child { background: var(--accent-p); opacity: 1; }
    .ap-mock main { padding: 16px; }
    .ap-card { background: var(--tint-p); border: 1px solid rgb(255 255 255 / .1); padding: 16px; border-radius: var(--round-p); }
    .ap-card span { display: inline-block; margin-top: 12px; padding: 8px 14px; font-weight: 600; background: var(--primary-p); color: var(--on-p); border-radius: var(--ctl-p); }
    .ap-card small { display: block; color: var(--mute-p); }
</style>
<form class="ax" action="{{ route('admin.smokepane.appearance') }}" method="POST">
    @csrf
    @if ($errors->any())
        <div class="alert alert-danger">{{ $errors->first() }}</div>
    @endif
    <div class="ap">
        <div>
            <section>
                <header><h2>Presets</h2><p>Fills the colors below. Nothing changes for users until you save.</p></header>
                <div class="ap-presets">
                    @foreach ($A::PRESETS as $name => $preset)
                        <button type="button" class="btn btn-default" data-preset="{{ json_encode((object) $preset) }}">{{ $name }}</button>
                    @endforeach
                </div>
            </section>
            <section>
                <header><h2>Colors</h2></header>
                <div class="ap-grid">
                    @foreach ($A::COLORS as $key => [$label, $default])
                        <label>{{ $label }}<input type="color" name="{{ $key }}" data-default="{{ $default }}" value="{{ old($key, $config[$key]) }}"></label>
                    @endforeach
                </div>
            </section>
            <section>
                <header><h2>Shape and type</h2></header>
                <div class="ap-grid">
                    @foreach ($A::RANGES as $key => [$label, $min, $max])
                        <label>{{ $label }} <output>{{ old($key, $config[$key]) }}</output><input type="range" name="{{ $key }}" min="{{ $min }}" max="{{ $max }}" value="{{ old($key, $config[$key]) }}"></label>
                    @endforeach
                    <label>Font<select class="form-control" name="font">
                        @foreach ($A::FONTS as $key => [$label])
                            <option value="{{ $key }}" {{ old('font', $config['font']) === $key ? 'selected' : '' }}>{{ $label }}</option>
                        @endforeach
                    </select></label>
                </div>
            </section>
            <section>
                <header><h2>Background and CSS</h2></header>
                <div class="form-group">
                    <label for="ap-image">Background image URL</label>
                    <input id="ap-image" class="form-control" type="url" name="image" placeholder="https://" value="{{ old('image', $config['image']) }}">
                </div>
                <div class="form-group">
                    <label for="ap-css">Custom CSS</label>
                    <textarea id="ap-css" class="form-control" name="css" rows="8" spellcheck="false">{{ old('css', $config['css']) }}</textarea>
                </div>
            </section>
            <button type="submit" class="btn btn-primary">Save appearance</button>
            <button type="submit" class="btn btn-default" name="reset" value="1" formnovalidate>Reset to default</button>
        </div>
        <div class="ap-preview" aria-hidden="true">
            <div class="ap-mock" id="ap-mock">
                <aside><i></i><i></i><i></i><i></i></aside>
                <main><div class="ap-card"><b>Survival server</b><small>Running</small><span>Start</span></div></main>
            </div>
        </div>
    </div>
</form>
<script>
(function () {
    var form = document.querySelector('form.ax'), mock = document.getElementById('ap-mock');
    function field(name) { return form.elements[name]; }
    function rgba(hex, a) { var n = parseInt(hex.slice(1), 16); return 'rgba(' + (n >> 16) + ',' + (n >> 8 & 255) + ',' + (n & 255) + ',' + a + ')'; }
    function draw() {
        var p = field('primary').value, n = parseInt(p.slice(1), 16);
        var light = ((n >> 16) * 299 + (n >> 8 & 255) * 587 + (n & 255) * 114) / 1000 > 140;
        var vars = { bg: field('bg').value, side: field('sidebar').value, text: field('text').value, mute: field('mute').value, accent: field('accent').value, primary: p, on: light ? '#09090b' : '#ffffff', tint: rgba(field('panel').value, field('tint').value / 100), round: (24 * field('radius').value / 100) + 'px', ctl: (10 * field('radius').value / 100) + 'px' };
        Object.keys(vars).forEach(function (k) { mock.style.setProperty('--' + k + '-p', vars[k]); });
        form.querySelectorAll('input[type=range]').forEach(function (i) { i.parentNode.querySelector('output').textContent = i.value; });
    }
    form.addEventListener('input', draw);
    form.querySelectorAll('[data-preset]').forEach(function (b) {
        b.addEventListener('click', function () {
            var preset = JSON.parse(b.dataset.preset);
            form.querySelectorAll('input[type=color]').forEach(function (i) { i.value = preset[i.name] || i.dataset.default; });
            draw();
        });
    });
    draw();
})();
</script>
@endsection
