<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Smokepane\SsoRules;

class SmokepaneRulesController extends Controller
{
    public function index()
    {
        $config = SsoRules::config();

        return view('admin.smokepane-rules', [
            'rules' => old('rules') ? (json_decode(old('rules'), true) ?: []) : $config['rules'],
            'conditions' => SsoRules::CONDITIONS,
            'hasToken' => (bool) $config['token'],
            'hasSecret' => (bool) $config['secret'],
            'last' => Cache::get('smokepane:rules:last'),
        ]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $request->validate(['rules' => 'required|json', 'token' => 'nullable|string|max:200', 'secret' => 'nullable|string|max:200']);
        $rules = validator(['rules' => json_decode($request->input('rules'), true)], [
            'rules' => 'present|array|max:25',
            'rules.*.match' => 'required|in:all,any',
            'rules.*.action' => 'required|in:discord,webhook',
            'rules.*.guild' => ['exclude_unless:rules.*.action,discord', 'required', 'regex:/^\d{15,22}$/'],
            'rules.*.role' => ['exclude_unless:rules.*.action,discord', 'required', 'regex:/^\d{15,22}$/'],
            'rules.*.url' => 'exclude_unless:rules.*.action,webhook|required|url|starts_with:https://|max:500',
            'rules.*.remove' => 'boolean',
            'rules.*.conditions' => 'required|array|min:1|max:10',
            'rules.*.conditions.*.type' => 'required|in:' . implode(',', array_keys(SsoRules::CONDITIONS)),
            'rules.*.conditions.*.not' => 'boolean',
            'rules.*.conditions.*.value' => 'nullable|string|max:100',
        ], [
            'rules.*.guild.*' => 'Each Discord rule needs a server ID (15 to 22 digits).',
            'rules.*.role.*' => 'Each Discord rule needs a role ID (15 to 22 digits).',
            'rules.*.url.*' => 'Each webhook rule needs an https:// URL.',
            'rules.*.conditions.*' => 'Each rule needs at least one condition.',
        ])->validate()['rules'] ?? [];

        SsoRules::save(array_values($rules), trim((string) $request->input('token')), trim((string) $request->input('secret')));
        $alert->success('Rules saved. They are applied within five minutes.')->flash();

        return redirect()->route('admin.smokepane.rules');
    }

    public function sync(AlertsMessageBag $alert)
    {
        set_time_limit(300);
        $result = SsoRules::syncAll();
        $alert->success("Checked {$result['users']} linked users.")->flash();

        return redirect()->route('admin.smokepane.rules');
    }
}
