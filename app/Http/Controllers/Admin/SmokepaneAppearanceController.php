<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Validation\Rule;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Smokepane\Appearance;

class SmokepaneAppearanceController extends Controller
{
    public function index()
    {
        return view('admin.smokepane-appearance', ['config' => Appearance::config()]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        if ($request->boolean('reset')) {
            Appearance::save([]);
        } else {
            $rules = [
                'font' => ['required', Rule::in(array_keys(Appearance::FONTS))],
                'image' => ['nullable', 'string', 'max:500', 'regex:#^https://[^\s"\'()\\\\<>]+$#'],
                'css' => 'nullable|string|max:20000',
            ];
            foreach (Appearance::COLORS as $key => $color) {
                $rules[$key] = ['required', 'regex:/^#[0-9a-fA-F]{6}$/'];
            }
            foreach (Appearance::RANGES as $key => [, $min, $max]) {
                $rules[$key] = "required|integer|between:$min,$max";
            }
            Appearance::save($request->validate($rules));
        }
        $alert->success('Panel appearance saved.')->flash();

        return redirect()->route('admin.smokepane.appearance');
    }
}
