@extends('layouts.admin')

@section('title')
    Admin Roles
@endsection

@section('content-header')
    <h1>Admin Roles<small>Limit what each administrator can see and change.</small></h1>
@endsection

@section('content')
<style>
    .rl { max-width: 880px; }
    .rl h2 { margin: 0 0 16px; font-size: 18px; }
    .rl-role { margin-bottom: 16px; padding: 20px; border: 1px solid var(--line-2); border-radius: 16px; background: var(--panel); }
    .rl-head { display: flex; flex-wrap: wrap; gap: 12px; margin-bottom: 16px; }
    .rl-head input { flex: 1 1 220px; width: auto; }
    .rl-group { margin: 0 0 12px; padding: 16px; border: 1px solid var(--line); border-radius: 12px; min-width: 0; }
    .rl-group-head { display: flex; justify-content: space-between; align-items: center; gap: 12px; }
    .rl-group p { margin: 4px 0 8px; }
    .rl-group label { display: flex; gap: 10px; margin: 0; cursor: pointer; }
    .rl-group input { flex: none; margin: 3px 0 0; }
    .rl-group-head label { font-weight: 400; color: var(--mute); }
    .rl label.rl-perm { padding: 10px 12px; border-radius: 10px; }
    .rl label.rl-perm + .rl-perm { margin-top: 4px; }
    .rl label.rl-perm:hover, .rl label.rl-perm:has(:checked) { background: rgb(255 255 255 / .06); }
    .rl-perm span { display: grid; gap: 2px; }
    .rl-perm small { font-weight: 400; }
    .rl-presets { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; }
    .rl-admins { margin: 32px 0 0; }
    .rl-admins label { display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin: 0; padding: 12px 0; border-top: 1px solid var(--line); }
    .rl-admins select { width: 220px; }
    .rl-save { position: sticky; bottom: 0; display: flex; justify-content: flex-end; margin-top: 16px; padding: 14px 0; background: var(--bg); border-top: 1px solid var(--line-2); }
</style>
<form class="rl" method="POST" action="{{ route('admin.smokepane.roles') }}">
    @csrf
    <h2>Roles</h2>
    <p class="text-muted">Settings, Application API, Add-ons, SSO Rules and this page are always super admin only. Node tokens, mounts and eggs give control over your machines, so grant it only to people you trust.</p>
    <div id="rl-list">
        @foreach ($roles as $id => $role)
            @include('admin.smokepane-role', ['id' => $id, 'role' => $role])
        @endforeach
    </div>
    <div class="rl-presets">
        <button type="button" class="btn btn-default" id="rl-add"><i class="fa fa-plus"></i> Blank role</button>
        <span class="text-muted">or start from</span>
        @foreach (\Pterodactyl\Services\Smokepane\Roles::PRESETS as $name => $perms)
            <button type="button" class="btn btn-default" data-preset="{{ $name }}" data-perms="{{ implode(' ', $perms) }}">{{ $name }}</button>
        @endforeach
    </div>

    <div class="rl-admins">
        <h2>Administrators</h2>
        <p class="text-muted">To add one, mark the user as an administrator on the Users page, save, then pick a role here. New administrators are super admins until you do.</p>
        @foreach ($admins as $admin)
            @php $current = $users[$admin->id] ?? ''; @endphp
            <label>
                <span><b>{{ $admin->username }}</b> <span class="text-muted">{{ $admin->email }}</span></span>
                <select class="form-control" name="assign[{{ $admin->id }}]" {{ $admin->id === Auth::user()->id ? 'disabled' : '' }}>
                    <option value="">Super admin</option>
                    @foreach ($roles as $id => $role)
                        <option value="{{ $id }}" {{ $current === $id ? 'selected' : '' }}>{{ $role['name'] }}</option>
                    @endforeach
                    @if ($current !== '' && !isset($roles[$current]))
                        <option value="{{ $current }}" selected>No access (role deleted)</option>
                    @endif
                </select>
            </label>
        @endforeach
    </div>
    <div class="rl-save"><button type="submit" class="btn btn-primary">Save roles</button></div>
</form>
<template id="rl-template">@include('admin.smokepane-role', ['id' => '__ID__', 'role' => []])</template>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            var list = document.getElementById('rl-list'), next = 0;
            function add(name, perms) {
                list.insertAdjacentHTML('beforeend', document.getElementById('rl-template').innerHTML.split('__ID__').join('new' + next++));
                var card = list.lastElementChild, input = card.querySelector('input');
                input.value = name;
                card.querySelectorAll('.rl-perm input').forEach(function (box) { box.checked = perms.indexOf(box.value) !== -1; });
                card.scrollIntoView({ block: 'nearest' });
                input.focus();
            }
            document.getElementById('rl-add').addEventListener('click', function () { add('', []); });
            document.querySelectorAll('[data-preset]').forEach(function (button) {
                button.addEventListener('click', function () { add(button.dataset.preset, button.dataset.perms.split(' ')); });
            });
            list.addEventListener('change', function (e) {
                var group = e.target.closest('.rl-group');
                if (group && e.target.matches('[data-all]')) {
                    group.querySelectorAll('.rl-perm input').forEach(function (box) { box.checked = e.target.checked; });
                }
            });
            list.addEventListener('click', function (e) {
                if (e.target.closest('[data-delete]')) e.target.closest('.rl-role').remove();
            });
        })();
    </script>
@endsection
