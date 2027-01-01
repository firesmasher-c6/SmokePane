@extends('layouts.admin')

@section('title')
    Announcements
@endsection

@section('content-header')
    <h1>Announcements<small>Banners on the panel. Times use {{ config('app.timezone') }}.</small></h1>
@endsection

@section('content')
<style>
    .an { width: 100%; }
    .an label { display: grid; gap: 6px; margin: 0; min-width: 0; }
    .an-card { display: grid; gap: 14px; margin-bottom: 16px; padding: 20px; border: 1px solid var(--line-2); border-radius: 16px; background: var(--panel); }
    .an-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 240px), 1fr)); gap: 14px; align-items: start; }
    .an-foot { display: flex; flex-wrap: wrap; align-items: center; gap: 16px; }
    .an .an-foot label { display: flex; align-items: center; gap: 8px; }
    .an-foot input { margin: 0; }
    .an-nodes { display: flex; flex-wrap: wrap; gap: 8px 16px; margin: 0; padding: 0; border: 0; }
    .an-nodes legend { margin: 0 0 8px; padding: 0; border: 0; font-size: 14px; font-weight: 700; color: inherit; }
    .an .an-nodes label { display: flex; align-items: center; gap: 8px; font-weight: 400; }
    .an-nodes input { margin: 0; }
    .an-foot button { margin-left: auto; }
    .an-save { display: flex; justify-content: space-between; gap: 12px; }
</style>
<form class="an" method="POST" action="{{ route('admin.smokepane.announcements') }}">
    @csrf
    <div id="an-list">
        @foreach ($items as $i => $a)
            @include('admin.smokepane-announcement', ['i' => $i, 'a' => $a])
        @endforeach
    </div>
    <div class="an-save">
        <button type="button" class="btn btn-default" id="an-add"><i class="fa fa-plus"></i> Add announcement</button>
        <button type="submit" class="btn btn-primary">Save announcements</button>
    </div>
</form>
<template id="an-template">@include('admin.smokepane-announcement', ['i' => '__I__', 'a' => []])</template>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            var list = document.getElementById('an-list'), next = 1000;
            function toggle(card) { card.querySelector('[data-hours]').hidden = card.querySelector('[data-mode]').value !== 'snooze'; card.querySelector('[data-color]').hidden = card.querySelector('[name$="[type]"]').value !== 'custom'; }
            list.querySelectorAll('.an-card').forEach(toggle);
            list.addEventListener('change', function (e) { if (e.target.matches('[data-mode], [name$="[type]"]')) toggle(e.target.closest('.an-card')); });
            list.addEventListener('click', function (e) { if (e.target.closest('[data-delete]')) e.target.closest('.an-card').remove(); });
            document.getElementById('an-add').addEventListener('click', function () {
                list.insertAdjacentHTML('beforeend', document.getElementById('an-template').innerHTML.split('__I__').join(next++));
                toggle(list.lastElementChild);
                list.lastElementChild.querySelector('input:not([type=hidden])').focus();
            });
        })();
    </script>
@endsection
