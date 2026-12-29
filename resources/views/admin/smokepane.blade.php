@extends('layouts.admin')

@section('title')
    Add-ons
@endsection

@section('content-header')
    <h1>Add-ons<small>Choose what users can install. Smokepane {{ \Pterodactyl\Http\Controllers\Admin\SmokepaneController::VERSION }}</small></h1>
@endsection

@section('content')
<form action="{{ route('admin.smokepane') }}" method="POST" enctype="multipart/form-data">
    @csrf
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Panel logo</h3></div>
        <div class="box-body">
            <img src="{{ $config['logo'] ?: '/smokepane-logo.svg' }}" alt="Current logo" width="48" height="48" style="object-fit:contain;margin-bottom:12px;display:block">
            <input type="file" name="logo_file" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload panel logo">
            <p class="help-block">PNG, JPG, WEBP or GIF, up to 1 MB. Press Save changes to apply.</p>
            <label class="checkbox-inline"><input type="checkbox" name="logo_reset" value="1"> Use the default logo</label>
        </div>
    </div>
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Installers</h3></div>
        <div class="box-body">
            @foreach (['plugins' => 'Plugin Installer', 'modpacks' => 'Modpack Installer', 'versions' => 'Version Changer'] as $key => $label)
                <label class="checkbox-inline"><input type="checkbox" name="{{ $key }}" value="1" {{ $config[$key] ? 'checked' : '' }}> {{ $label }}</label>
            @endforeach
        </div>
    </div>
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Built-in server types</h3></div>
        <div class="box-body">
            @foreach ($builtin as $name)
                <label class="checkbox-inline"><input type="checkbox" name="on[]" value="{{ $name }}" {{ in_array($name, $config['off']) ? '' : 'checked' }}> {{ $name }}</label>
            @endforeach
        </div>
    </div>
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Your versions</h3></div>
        <div class="box-body table-responsive no-padding">
            <table class="table">
                <thead><tr><th>Type name</th><th>Version</th><th>Direct .jar URL</th><th>Logo (optional)</th><th></th></tr></thead>
                <tbody id="sp-rows">
                    @foreach (old('custom', $config['custom']) as $i => $row)
                        <tr>
                            @foreach (['name', 'version', 'url', 'icon'] as $field)
                                @if ($field === 'icon')
                                    <td class="sp-logo">
                                        <img src="{{ $row['icon'] ?? '' }}" alt="" {{ empty($row['icon']) ? 'hidden' : '' }}>
                                        <input type="file" name="custom[{{ $i }}][file]" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload logo">
                                        <input class="form-control" name="custom[{{ $i }}][icon]" value="{{ $row['icon'] ?? '' }}" placeholder="or paste an https URL" aria-label="Logo URL">
                                    </td>
                                @else
                                    <td><input class="form-control" name="custom[{{ $i }}][{{ $field }}]" value="{{ $row[$field] ?? '' }}" aria-label="{{ $field }}"></td>
                                @endif
                            @endforeach
                            <td><button type="button" class="btn btn-danger" data-remove aria-label="Remove row"><i class="fa fa-trash"></i></button></td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        </div>
        <div class="box-footer">
            <button type="button" class="btn" id="sp-add"><i class="fa fa-plus"></i> Add version</button>
            <button type="submit" class="btn btn-primary pull-right"><i class="fa fa-check"></i> Save changes</button>
        </div>
    </div>
</form>
<style>
    .sp-logo { min-width: 260px; }
    .sp-logo img { width: 40px; height: 40px; object-fit: contain; border-radius: 8px; margin-bottom: 6px; }
    .sp-logo img[hidden] { display: none; }
    .sp-logo input[type=file] { margin-bottom: 6px; max-width: 100%; }
</style>
<script>
    (function () {
        var rows = document.getElementById('sp-rows'), next = Date.now();
        document.getElementById('sp-add').addEventListener('click', function () {
            var i = next++;
            rows.insertAdjacentHTML('beforeend', '<tr>' + ['name', 'version', 'url'].map(function (f) {
                return '<td><input class="form-control" name="custom[' + i + '][' + f + ']" aria-label="' + f + '"></td>';
            }).join('') + '<td class="sp-logo"><img alt="" hidden><input type="file" name="custom[' + i + '][file]" accept="image/png,image/jpeg,image/webp,image/gif" aria-label="Upload logo"><input class="form-control" name="custom[' + i + '][icon]" placeholder="or paste an https URL" aria-label="Logo URL"></td>' + '<td><button type="button" class="btn btn-danger" data-remove aria-label="Remove row"><i class="fa fa-trash"></i></button></td></tr>');
        });
        rows.addEventListener('change', function (e) {
            if (e.target.type !== 'file' || !e.target.files[0]) return;
            var file = e.target.files[0], img = e.target.parentNode.querySelector('img');
            if (file.size > 1048576) {
                e.target.value = '';
                e.target.setCustomValidity('Image must be 1 MB or smaller.');
                e.target.reportValidity();
                return;
            }
            e.target.setCustomValidity('');
            img.src = URL.createObjectURL(file);
            img.hidden = false;
        });
        rows.addEventListener('click', function (e) {
            var button = e.target.closest('[data-remove]');
            if (button) button.closest('tr').remove();
        });
    })();
</script>
@endsection
