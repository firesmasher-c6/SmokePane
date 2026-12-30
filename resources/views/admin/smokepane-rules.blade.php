@extends('layouts.admin')

@section('title')
    SSO Rules
@endsection

@section('content-header')
    <h1>SSO Rules<small>Give roles to linked accounts that meet your conditions.</small></h1>
@endsection

@section('content')
<style>
    .sp-cond { display: flex; flex-wrap: wrap; gap: 8px; margin-bottom: 8px; }
    .sp-cond > select, .sp-cond > input { width: auto; }
    .sp-cond > [data-f="type"] { flex: 1 1 16rem; }
    .sp-inline { display: inline-block; width: auto; margin: 0 4px; }
</style>
<form id="sp-rules-form" method="POST" action="{{ route('admin.smokepane.rules') }}">
    @csrf
    <input type="hidden" name="rules">
    <div class="box">
        <div class="box-header with-border"><h3 class="box-title">Secrets</h3></div>
        <div class="box-body row">
            <div class="col-md-6 form-group">
                <label for="sp-token">Discord bot token</label>
                <input class="form-control" type="password" id="sp-token" name="token" autocomplete="new-password" placeholder="{{ $hasToken ? 'Saved. Leave empty to keep it.' : '' }}">
                <p class="help-block">The bot needs Manage Roles, and its role must sit above the roles it gives.</p>
            </div>
            <div class="col-md-6 form-group">
                <label for="sp-secret">Webhook signing secret</label>
                <input class="form-control" type="password" id="sp-secret" name="secret" autocomplete="new-password" placeholder="{{ $hasSecret ? 'Saved. Leave empty to keep it.' : '' }}">
                <p class="help-block">Optional. Sent as an HMAC-SHA256 X-Signature header.</p>
            </div>
        </div>
    </div>
    <div id="sp-rules"></div>
    <button type="button" class="btn btn-default" id="sp-add-rule">Add rule</button>
    <button type="submit" class="btn btn-primary pull-right">Save rules</button>
</form>
<div class="box" style="margin-top:24px">
    <div class="box-body">
        @if ($last)
            <p>Last check: {{ $last['time'] }}, {{ $last['users'] }} linked users.</p>
            @foreach ($last['errors'] as $error)
                <p class="text-danger">{{ $error }}</p>
            @endforeach
        @else
            <p>No check has run yet.</p>
        @endif
        <form method="POST" action="{{ route('admin.smokepane.rules.sync') }}">
            @csrf
            <button type="submit" class="btn btn-default">Check saved rules now</button>
        </form>
    </div>
</div>

<template id="sp-rule">
    <div class="box" data-rule>
        <div class="box-header with-border">
            When
            <select class="form-control sp-inline" data-f="match" aria-label="Match"><option value="all">all</option><option value="any">any</option></select>
            of these are true
            <button type="button" class="btn btn-xs btn-danger pull-right" data-remove-rule>Delete rule</button>
        </div>
        <div class="box-body">
            <div data-conditions></div>
            <button type="button" class="btn btn-sm btn-default" data-add-condition>Add condition</button>
            <hr>
            <div class="row">
                <div class="col-md-4 form-group">
                    <label>Then<select class="form-control" data-f="action"><option value="discord">Give a Discord role</option><option value="webhook">Call a webhook</option></select></label>
                </div>
                <div class="col-md-4 form-group" data-for="discord"><label>Discord server ID<input class="form-control" data-f="guild" inputmode="numeric"></label></div>
                <div class="col-md-4 form-group" data-for="discord"><label>Role ID<input class="form-control" data-f="role" inputmode="numeric"></label></div>
                <div class="col-md-8 form-group" data-for="webhook"><label style="width:100%">Webhook URL<input class="form-control" type="url" data-f="url" placeholder="https://"></label></div>
            </div>
            <label data-for="discord"><input type="checkbox" data-f="remove"> Remove the role when the conditions stop matching</label>
        </div>
    </div>
</template>
<template id="sp-condition">
    <div class="sp-cond" data-condition>
        <select class="form-control" data-f="not" aria-label="Is or is not"><option value="">is true:</option><option value="1">is NOT true:</option></select>
        <select class="form-control" data-f="type" aria-label="Condition">
            @foreach ($conditions as $key => $condition)
                <option value="{{ $key }}" data-input="{{ $condition[1] }}">{{ $condition[0] }}</option>
            @endforeach
        </select>
        <input class="form-control" data-f="value" aria-label="Value">
        <button type="button" class="btn btn-sm btn-default" data-remove-condition aria-label="Remove condition">Remove</button>
    </div>
</template>
@endsection

@section('footer-scripts')
    @parent
    <script>
        (function () {
            var list = document.getElementById('sp-rules'), form = document.getElementById('sp-rules-form');
            function clone(id) { return document.getElementById(id).content.firstElementChild.cloneNode(true); }
            function field(el, name) { return el.querySelector('[data-f="' + name + '"]'); }
            function addCondition(rule, data) {
                var row = clone('sp-condition'), type = field(row, 'type'), value = field(row, 'value');
                type.value = data.type || 'owns_active';
                field(row, 'not').value = data.not ? '1' : '';
                value.value = data.value || '';
                function toggle() {
                    var kind = type.selectedOptions[0].dataset.input;
                    value.hidden = !kind;
                    value.type = kind || 'text';
                    if (kind === 'number' && !value.value) value.value = 1;
                }
                type.addEventListener('change', function () { value.value = ''; toggle(); });
                toggle();
                row.querySelector('[data-remove-condition]').addEventListener('click', function () { row.remove(); });
                rule.querySelector('[data-conditions]').appendChild(row);
            }
            function addRule(data) {
                var rule = clone('sp-rule'), action = field(rule, 'action');
                ['match', 'action', 'guild', 'role', 'url'].forEach(function (k) { if (data[k]) field(rule, k).value = data[k]; });
                field(rule, 'remove').checked = data.remove === undefined || !!Number(data.remove);
                function toggle() {
                    rule.querySelectorAll('[data-for]').forEach(function (el) { el.hidden = el.dataset.for !== action.value; });
                }
                action.addEventListener('change', toggle);
                toggle();
                (data.conditions || [{}]).forEach(function (c) { addCondition(rule, c); });
                rule.querySelector('[data-add-condition]').addEventListener('click', function () { addCondition(rule, {}); });
                rule.querySelector('[data-remove-rule]').addEventListener('click', function () { rule.remove(); });
                list.appendChild(rule);
            }
            (@json($rules)).forEach(addRule);
            document.getElementById('sp-add-rule').addEventListener('click', function () { addRule({}); });
            form.addEventListener('submit', function () {
                form.elements.rules.value = JSON.stringify(Array.from(list.querySelectorAll('[data-rule]')).map(function (rule) {
                    return {
                        match: field(rule, 'match').value, action: field(rule, 'action').value,
                        guild: field(rule, 'guild').value.trim(), role: field(rule, 'role').value.trim(), url: field(rule, 'url').value.trim(),
                        remove: field(rule, 'remove').checked,
                        conditions: Array.from(rule.querySelectorAll('[data-condition]')).map(function (row) {
                            return { type: field(row, 'type').value, not: !!field(row, 'not').value, value: field(row, 'value').value };
                        })
                    };
                }));
            });
        })();
    </script>
@endsection
