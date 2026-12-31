@extends('layouts.admin')

@section('title')
    SSO Rules
@endsection

@section('content-header')
    <h1>SSO Rules<small>Give roles to linked accounts that meet your conditions.</small></h1>
@endsection

@section('content')
<style>
    .sr { width: 100%; }
    .sr h2 { margin: 0; font-size: 18px; }
    .sr p { margin: 0; max-width: 65ch; }
    .sr label { display: grid; gap: 6px; margin: 0; min-width: 0; }
    .sr-bar { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; padding: 0 0 20px; border-bottom: 1px solid var(--line); }
    .sr-errors { width: 100%; margin: 0; padding: 0; list-style: none; }
    .sr details { border-bottom: 1px solid var(--line); }
    .sr summary { display: flex; flex-wrap: wrap; justify-content: space-between; gap: 4px 16px; padding: 18px 0; cursor: pointer; }
    .sr summary span { color: var(--mute); }
    .sr-grid { display: grid; grid-template-columns: repeat(auto-fit, minmax(min(100%, 260px), 1fr)); gap: 16px; align-items: start; }
    .sr details .sr-grid { padding-bottom: 20px; }
    .sr-title { display: flex; flex-wrap: wrap; align-items: center; justify-content: space-between; gap: 12px; margin: 28px 0 16px; }
    .sr-rule { margin-bottom: 16px; border: 1px solid var(--line-2); border-radius: 16px; background: var(--panel); }
    .sr-part { padding: 20px; }
    .sr-part + .sr-part { border-top: 1px solid var(--line); }
    .sr-line { display: flex; flex-wrap: wrap; align-items: center; gap: 8px; margin-bottom: 14px; font-weight: 600; }
    .sr-line .form-control { width: auto; }
    .sr-line [data-remove-rule] { margin-left: auto; }
    .sr-cond { display: grid; grid-template-columns: 3.5rem 7rem minmax(0, 1fr) minmax(0, 10rem) 40px; gap: 8px; align-items: center; margin-bottom: 8px; }
    .sr-cond [data-join] { color: var(--mute); text-align: right; }
    .sr-cond [data-f="type"] { grid-column: 3; }
    .sr-cond [data-f="value"] { grid-column: 4; }
    .sr-cond [data-remove-condition] { grid-column: 5; grid-row: 1; height: 40px; padding: 0; }
    .sr-cond [data-f="type"]:has(~ [data-f="value"][hidden]) { grid-column: 3 / 5; }
    .sr-add { margin-left: 4rem; }
    .sr-check { display: flex !important; grid-auto-flow: column; align-items: center; gap: 8px; margin-top: 16px !important; }
    .sr-check input { margin: 0; }
    .sr-empty { display: none; padding: 40px 20px; border: 1px dashed var(--line-2); border-radius: 16px; text-align: center; color: var(--mute); }
    .sr-empty p { margin: 0 auto; }
    #sp-rules:empty + .sr-empty { display: block; }
    .sr-save { position: sticky; bottom: calc(12px + env(safe-area-inset-bottom, 0px)); z-index: 5; display: flex; flex-wrap: wrap; justify-content: space-between; align-items: center; gap: 12px; margin-top: 16px; padding: 12px 12px 12px 16px; background: var(--panel); border: 1px solid var(--line-2); border-radius: 14px; color: var(--mute); }
    @media (max-width: 767px) {
        .sr-cond { grid-template-columns: minmax(0, 1fr) 40px; margin-bottom: 16px; }
        .sr-cond [data-join] { grid-column: 1 / -1; text-align: left; }
        .sr-cond [data-f="not"], .sr-cond [data-f="type"], .sr-cond [data-f="value"], .sr-cond [data-f="type"]:has(~ [data-f="value"][hidden]) { grid-column: 1; }
        .sr-cond [data-remove-condition] { grid-column: 2; grid-row: 2; }
        .sr-add { margin-left: 0; }
    }
</style>
<div class="sr">
    <div class="sr-bar">
        <div>
            @if ($last)
                <p><b>Last check</b> {{ $last['time'] }} · {{ $last['users'] }} linked {{ $last['users'] === 1 ? 'user' : 'users' }} · <span class="{{ $last['errors'] ? 'text-danger' : 'text-success' }}">{{ $last['errors'] ? 'Finished with errors' : 'No errors' }}</span></p>
            @else
                <p><b>No check has run yet.</b></p>
            @endif
            <p class="text-muted">Saved rules are applied within five minutes.</p>
        </div>
        <form method="POST" action="{{ route('admin.smokepane.rules.sync') }}">
            @csrf
            <button type="submit" class="btn btn-default">Check saved rules now</button>
        </form>
        @if ($last && $last['errors'])
            <ul class="sr-errors text-danger">
                @foreach ($last['errors'] as $error)
                    <li>{{ $error }}</li>
                @endforeach
            </ul>
        @endif
    </div>
    <form id="sp-rules-form" method="POST" action="{{ route('admin.smokepane.rules') }}">
        @csrf
        <input type="hidden" name="rules">
        <details {{ $hasToken || $hasSecret ? '' : 'open' }}>
            <summary><b>Connections</b><span>Discord bot token {{ $hasToken ? 'saved' : 'not set' }} · Signing secret {{ $hasSecret ? 'saved' : 'not set' }}</span></summary>
            <div class="sr-grid">
                <div>
                    <label for="sp-token">Discord bot token<input class="form-control" type="password" id="sp-token" name="token" autocomplete="new-password" placeholder="{{ $hasToken ? 'Saved. Leave empty to keep it.' : '' }}"></label>
                    <p class="help-block">The bot needs Manage Roles, and its role must sit above the roles it gives.</p>
                </div>
                <div>
                    <label for="sp-secret">Webhook signing secret<input class="form-control" type="password" id="sp-secret" name="secret" autocomplete="new-password" placeholder="{{ $hasSecret ? 'Saved. Leave empty to keep it.' : '' }}"></label>
                    <p class="help-block">Optional. Sent as an HMAC-SHA256 X-Signature header.</p>
                </div>
            </div>
        </details>
        <div class="sr-title">
            <h2>Rules</h2>
            <button type="button" class="btn btn-default" id="sp-add-rule"><i class="fa fa-plus"></i> Add rule</button>
        </div>
        <div id="sp-rules"></div>
        <div class="sr-empty"><p>No rules yet. Add one to give a Discord role or call a webhook when a linked user matches.</p></div>
        <div class="sr-save"><span>Up to 25 rules.</span><button type="submit" class="btn btn-primary">Save rules</button></div>
    </form>
</div>

<template id="sp-rule">
    <section class="sr-rule" data-rule>
        <div class="sr-part">
            <div class="sr-line">
                When
                <select class="form-control" data-f="match" aria-label="Match"><option value="all">all</option><option value="any">any</option></select>
                of these are true
                <button type="button" class="btn btn-sm btn-danger" data-remove-rule>Delete rule</button>
            </div>
            <div data-conditions></div>
            <button type="button" class="btn btn-sm btn-default sr-add" data-add-condition><i class="fa fa-plus"></i> Add condition</button>
        </div>
        <div class="sr-part">
            <div class="sr-line">
                Then
                <select class="form-control" data-f="action" aria-label="Action"><option value="discord">give a Discord role</option><option value="webhook">call a webhook</option></select>
            </div>
            <div class="sr-grid" data-for="discord">
                <label>Discord server ID<input class="form-control" data-f="guild" inputmode="numeric"></label>
                <label>Role ID<input class="form-control" data-f="role" inputmode="numeric"></label>
            </div>
            <label data-for="webhook">Webhook URL<input class="form-control" type="url" data-f="url" placeholder="https://"></label>
            <label class="sr-check" data-for="discord"><input type="checkbox" data-f="remove"> Remove the role when the conditions stop matching</label>
        </div>
    </section>
</template>
<template id="sp-condition">
    <div class="sr-cond" data-condition>
        <span data-join></span>
        <select class="form-control" data-f="not" aria-label="Is or is not"><option value="">is true</option><option value="1">is not true</option></select>
        <select class="form-control" data-f="type" aria-label="Condition">
            @foreach ($conditions as $key => $condition)
                <option value="{{ $key }}" data-input="{{ $condition[1] }}">{{ $condition[0] }}</option>
            @endforeach
        </select>
        <input class="form-control" data-f="value" aria-label="Value">
        <button type="button" class="btn btn-default" data-remove-condition aria-label="Remove condition" title="Remove condition"><i class="fa fa-times"></i></button>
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
            function join(rule) {
                var word = field(rule, 'match').value === 'any' ? 'or' : 'and';
                rule.querySelectorAll('[data-join]').forEach(function (el, i) { el.textContent = i ? word : 'if'; });
            }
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
                row.querySelector('[data-remove-condition]').addEventListener('click', function () { row.remove(); join(rule); });
                rule.querySelector('[data-conditions]').appendChild(row);
                join(rule);
            }
            function addRule(data) {
                var rule = clone('sp-rule'), action = field(rule, 'action');
                ['match', 'action', 'guild', 'role', 'url'].forEach(function (k) { if (data[k]) field(rule, k).value = data[k]; });
                field(rule, 'remove').checked = data.remove === undefined || !!Number(data.remove);
                function toggle() {
                    rule.querySelectorAll('[data-for]').forEach(function (el) { el.hidden = el.dataset.for !== action.value; });
                }
                action.addEventListener('change', toggle);
                field(rule, 'match').addEventListener('change', function () { join(rule); });
                toggle();
                (data.conditions || [{}]).forEach(function (c) { addCondition(rule, c); });
                rule.querySelector('[data-add-condition]').addEventListener('click', function () { addCondition(rule, {}); });
                rule.querySelector('[data-remove-rule]').addEventListener('click', function () { rule.remove(); });
                list.appendChild(rule);
                return rule;
            }
            (@json($rules)).forEach(addRule);
            document.getElementById('sp-add-rule').addEventListener('click', function () { addRule({}).querySelector('select').focus(); });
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
