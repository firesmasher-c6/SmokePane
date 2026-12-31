<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Services\Smokepane\Menu;
use Pterodactyl\Http\Controllers\Controller;

class SmokepaneMenuController extends Controller
{
    public function index()
    {
        $data = ['sidebars' => [], 'footer' => Menu::config()['footer']];
        $names = [];
        $defaults = [];
        foreach (array_keys(Menu::SIDEBARS) as $key) {
            $data['sidebars'][$key] = Menu::layout($key);
            $names[$key] = Menu::names($key);
            $defaults[$key] = Menu::defaults($key);
        }

        return view('admin.smokepane-menu', ['data' => $data, 'names' => $names, 'defaults' => $defaults]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        if ($request->boolean('reset')) {
            Menu::reset();
        } else {
            $request->validate(['menu' => 'required|json|max:100000']);
            Menu::save((array) json_decode($request->input('menu'), true));
        }
        $alert->success('Menus and footer saved.')->flash();

        return redirect()->route('admin.smokepane.menu');
    }
}
