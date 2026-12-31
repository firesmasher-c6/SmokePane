@extends('layouts.admin')

@section('title')
    Egg Catalog
@endsection

@section('content-header')
    <h1>Egg Catalog<small>Install official Pterodactyl eggs in one click.</small></h1>
@endsection

@section('content')
<style>
    .sp-egg-art { position: relative; display: grid; place-items: center; width: 120px; height: 56px; overflow: hidden; border-radius: 10px; background: rgb(255 255 255 / 0.07); font-size: 22px; font-weight: 600; }
    .sp-egg-art img { position: absolute; inset: 0; width: 100%; height: 100%; object-fit: cover; }
    .sp-egg-art img[data-icon] { object-fit: contain; padding: 8px; }
    .sp-egg-art[data-loaded] span { visibility: hidden; }
    .sp-egg-actions { display: flex; flex-wrap: nowrap; justify-content: flex-end; align-items: center; gap: 8px; white-space: nowrap; }
    .sp-egg-actions form { margin: 0; }
    #sp-egg-status { position: fixed; right: 20px; bottom: 20px; z-index: 1050; max-width: min(420px, calc(100vw - 40px)); margin: 0; }
</style>
<div id="sp-egg-status" role="status" aria-live="polite" hidden></div>
@php $eggs = $catalog['eggs'] ?? []; @endphp
<div class="box">
    <div class="box-header with-border">
        <div class="row">
            <div class="col-md-5 form-group">
                <label for="sp-egg-search">Search</label>
                <input class="form-control" type="search" id="sp-egg-search" placeholder="Name, description or author" autocomplete="off">
            </div>
            <div class="col-sm-6 col-md-2 form-group">
                <label for="sp-egg-category">Category</label>
                <select class="form-control" id="sp-egg-category">
                    <option value="">All</option>
                    @foreach (collect($eggs)->pluck('category')->unique()->sort() as $category)
                        <option>{{ $category }}</option>
                    @endforeach
                </select>
            </div>
            <div class="col-sm-6 col-md-3 form-group">
                <label for="sp-egg-nest">Install into nest</label>
                <select class="form-control" id="sp-egg-nest">
                    <option value="">Automatic (by category)</option>
                    @foreach ($nests as $nest)
                        <option value="{{ $nest->id }}">{{ $nest->name }}</option>
                    @endforeach
                </select>
            </div>
            <form class="col-md-2 form-group" method="POST" action="{{ route('admin.smokepane.eggs.refresh') }}">
                @csrf
                <label>&nbsp;</label>
                <button type="submit" class="btn btn-default btn-block">Refresh catalog</button>
            </form>
        </div>
        <p class="help-block" role="status"><span id="sp-egg-count">{{ count($eggs) }}</span> of {{ count($eggs) }} eggs</p>
    </div>
    <div class="box-body table-responsive no-padding">
        <table class="table table-hover">
            <thead><tr><th><span class="sr-only">Image</span></th><th>Egg</th><th>Category</th><th class="text-right">Action</th></tr></thead>
            <tbody>
                @forelse ($eggs as $id => $egg)
                    @php $has = isset($installed[$id]); @endphp
                    <tr data-egg data-category="{{ $egg['category'] }}" data-text="{{ mb_strtolower($egg['name'] . ' ' . $egg['description'] . ' ' . $egg['author'] . ' ' . $egg['source']) }}">
                        <td style="width:136px">
                            @php $images = \Pterodactyl\Services\Smokepane\EggImages::for($egg['source']); @endphp
                            <div class="sp-egg-art" aria-hidden="true">
                                <span>{{ mb_strtoupper(mb_substr($egg['name'], 0, 1)) }}</span>
                                <img data-sources="{{ json_encode($images) }}" alt="" loading="lazy" referrerpolicy="no-referrer">
                            </div>
                        </td>
                        <td>
                            <strong>{{ $egg['name'] }}</strong> <span class="label label-success" data-installed @if (!$has) hidden @endif>Installed</span>
                            <p class="text-muted small" style="margin:4px 0 0;max-width:75ch">{{ \Illuminate\Support\Str::limit($egg['description'], 180) }}</p>
                        </td>
                        <td>{{ $egg['category'] }}</td>
                        <td class="text-right">
                            <div class="sp-egg-actions">
                            <form method="POST" action="{{ route('admin.smokepane.eggs') }}" data-install data-name="{{ $egg['name'] }}" style="display:inline-block" @if ($has) data-update="{{ $egg['name'] }}" @endif>
                                @csrf
                                <input type="hidden" name="egg" value="{{ $id }}">
                                <input type="hidden" name="nest" value="">
                                <button type="submit" class="btn btn-sm {{ $has ? 'btn-default' : 'btn-primary' }}" aria-label="{{ $has ? 'Update' : 'Install' }} {{ $egg['name'] }}">{{ $has ? 'Update' : 'Install' }}</button>
                            </form>
                                <form method="POST" action="{{ route('admin.smokepane.eggs.delete') }}" data-remove="{{ $egg['name'] }}" style="display:{{ $has ? 'inline-block' : 'none' }}">
                                    @csrf
                                    @method('DELETE')
                                    <input type="hidden" name="egg" value="{{ $id }}">
                                    <button type="submit" class="btn btn-sm btn-danger" aria-label="Remove {{ $egg['name'] }}">Remove</button>
                                </form>
                            </div>
                        </td>
                    </tr>
                @empty
                    <tr><td colspan="4">The catalog is empty. Use Refresh catalog to download it.</td></tr>
                @endforelse
                <tr id="sp-egg-none" hidden><td colspan="4">No eggs match your search.</td></tr>
            </tbody>
        </table>
    </div>
</div>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            document.querySelectorAll('.sp-egg-art img').forEach(function (img) {
                var sources = JSON.parse(img.dataset.sources), at = 0;
                function loaded() {
                    if (img.src.indexOf('.jpg') === -1) img.setAttribute('data-icon', '');
                    img.parentNode.setAttribute('data-loaded', '');
                }
                function failed() {
                    if (++at < sources.length) img.src = sources[at];
                    else img.remove();
                }
                img.addEventListener('load', loaded);
                img.addEventListener('error', failed);
                // Set after the listeners, so no load or error is missed.
                img.src = sources[0];
            });
            var search = document.getElementById('sp-egg-search'), category = document.getElementById('sp-egg-category');
            var rows = document.querySelectorAll('[data-egg]');
            function filter() {
                var q = search.value.trim().toLowerCase(), shown = 0;
                rows.forEach(function (row) {
                    var ok = row.dataset.text.indexOf(q) !== -1 && (!category.value || row.dataset.category === category.value);
                    row.hidden = !ok;
                    if (ok) shown++;
                });
                document.getElementById('sp-egg-count').textContent = shown;
                document.getElementById('sp-egg-none').hidden = shown > 0 || !rows.length;
            }
            search.addEventListener('input', filter);
            category.addEventListener('change', filter);
            var toast = document.getElementById('sp-egg-status');
            function say(ok, message) {
                toast.className = 'alert ' + (ok ? 'alert-success' : 'alert-danger');
                toast.textContent = message;
                toast.hidden = false;
                clearTimeout(say.timer);
                if (ok) say.timer = setTimeout(function () { toast.hidden = true; }, 4000);
            }
            function setInstalled(row, installed) {
                var form = row.querySelector('[data-install]'), button = form.querySelector('button');
                row.querySelector('[data-installed]').hidden = !installed;
                row.querySelector('[data-remove]').style.display = installed ? 'inline-block' : 'none';
                if (installed) form.dataset.update = form.dataset.name;
                else delete form.dataset.update;
                button.textContent = installed ? 'Update' : 'Install';
                button.setAttribute('aria-label', button.textContent + ' ' + form.dataset.name);
                button.classList.toggle('btn-primary', !installed);
                button.classList.toggle('btn-default', installed);
            }
            // Sent in the background, so the search, category and scroll position stay.
            function send(form, installed) {
                var row = form.closest('[data-egg]'), buttons = row.querySelectorAll('button');
                var body = new FormData(form);
                buttons.forEach(function (b) { b.disabled = true; });
                fetch(form.action, { method: 'POST', body: body, credentials: 'same-origin', headers: { Accept: 'application/json', 'X-Requested-With': 'XMLHttpRequest' } })
                    .then(function (response) {
                        return response.json().then(function (data) {
                            var ok = response.ok && data.ok === true;
                            if (ok) setInstalled(row, installed);
                            say(ok, data.message || 'Request failed.');
                        });
                    })
                    .catch(function () { say(false, 'Request failed. Reload the page and try again.'); })
                    .then(function () { buttons.forEach(function (b) { b.disabled = false; }); });
            }
            document.querySelectorAll('[data-install]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    var go = form.dataset.update
                        ? window.smokepaneDialog({ title: 'Update ' + form.dataset.update + '?', message: 'Your changes to this egg will be replaced.', confirm: 'Update' })
                        : Promise.resolve(true);
                    go.then(function (ok) {
                        if (!ok) return;
                        form.elements.nest.value = document.getElementById('sp-egg-nest').value;
                        send(form, true);
                    });
                });
            });
            document.querySelectorAll('[data-remove]').forEach(function (form) {
                form.addEventListener('submit', function (event) {
                    event.preventDefault();
                    window.smokepaneDialog({ title: 'Remove ' + form.dataset.remove + '?', message: 'It is deleted from the panel.', confirm: 'Remove', danger: true, type: form.dataset.remove })
                        .then(function (ok) { if (ok) send(form, false); });
                });
            });
        })();
    </script>
@endsection
