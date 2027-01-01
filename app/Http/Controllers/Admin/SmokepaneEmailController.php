<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Smokepane\MailTheme;
use Illuminate\Validation\ValidationException;
use Pterodactyl\Notifications\SmokepaneTestMail;

class SmokepaneEmailController extends Controller
{
    public function index()
    {
        return view('admin.smokepane-emails', ['config' => MailTheme::config(), 'presets' => MailTheme::presets()]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $data = $request->validate(['html' => 'required|string|max:60000', 'css' => 'nullable|string|max:20000']);
        $css = (string) ($data['css'] ?? '');
        if ($problem = MailTheme::problem($data['html'], $css)) {
            throw ValidationException::withMessages(['html' => $problem]);
        }
        MailTheme::save(['enabled' => $request->boolean('enabled'), 'html' => $data['html'], 'css' => $css]);
        $alert->success('Email template saved.')->flash();

        return redirect()->route('admin.smokepane.emails');
    }

    public function test(Request $request, AlertsMessageBag $alert)
    {
        try {
            $request->user()->notify(new SmokepaneTestMail());
            $alert->success('Test email sent to ' . $request->user()->email . '.')->flash();
        } catch (\Throwable $e) {
            $alert->danger('Could not send: ' . $e->getMessage())->flash();
        }

        return redirect()->route('admin.smokepane.emails');
    }
}
