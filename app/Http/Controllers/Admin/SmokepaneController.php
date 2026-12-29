<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Pterodactyl\Http\Controllers\Controller;
use Prologue\Alerts\AlertsMessageBag;

class SmokepaneController extends Controller
{
    public const VERSION = '1.0.0';

    public const BUILTIN = ['Paper', 'Folia', 'Velocity', 'Purpur', 'Vanilla', 'Snapshot', 'Fabric'];

    public static function config(): array
    {
        $file = public_path('smokepane/addons.json');
        $saved = is_readable($file) ? json_decode(file_get_contents($file), true) : null;

        $defaults = ['plugins' => true, 'modpacks' => true, 'versions' => true, 'off' => [], 'custom' => [], 'logo' => '', 'splitter' => false, 'split' => []];
        $config = array_merge($defaults, is_array($saved) ? $saved : []);
        foreach (['off', 'custom', 'split'] as $key) {
            $config[$key] = is_array($config[$key]) ? $config[$key] : [];
        }
        $config['custom'] = array_values(array_filter($config['custom'], 'is_array'));
        $config['logo'] = is_string($config['logo']) ? $config['logo'] : '';

        return $config;
    }

    public function index()
    {
        return view('admin.smokepane', ['config' => self::config(), 'builtin' => self::BUILTIN]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $request->validate([
            'logo_file' => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:1024',
            'custom' => 'nullable|array|max:100',
            'custom.*.name' => 'nullable|string|max:30',
            'custom.*.version' => 'nullable|string|max:30',
            'custom.*.url' => 'nullable|url|starts_with:https://,http://|max:500',
            'custom.*.icon' => ['nullable', 'string', 'max:500', 'regex:#^(https://|/smokepane/icons/[a-f0-9]+\.(png|jpg|jpeg|webp|gif)$)#'],
            'custom.*.file' => 'nullable|file|mimes:png,jpg,jpeg,webp,gif|max:1024',
        ]);
        $rows = $request->input('custom', []);
        foreach ($rows as $i => $row) {
            $upload = $request->file("custom.$i.file");
            if ($upload) {
                $name = sha1_file($upload->getRealPath()) . '.' . $upload->extension();
                File::ensureDirectoryExists(public_path('smokepane/icons'));
                File::copy($upload->getRealPath(), public_path("smokepane/icons/$name"));
                File::chmod(public_path("smokepane/icons/$name"), 0644);
                $rows[$i]['icon'] = "/smokepane/icons/$name";
            }
        }
        $custom = array_values(array_filter(
            $rows,
            fn ($row) => !empty($row['name']) && !empty($row['version']) && !empty($row['url'])
        ));

        $logo = $request->boolean('logo_reset') ? '' : self::config()['logo'];
        if ($upload = $request->file('logo_file')) {
            $name = sha1_file($upload->getRealPath()) . '.' . $upload->extension();
            File::ensureDirectoryExists(public_path('smokepane/icons'));
            File::copy($upload->getRealPath(), public_path("smokepane/icons/$name"));
            File::chmod(public_path("smokepane/icons/$name"), 0644);
            $logo = "/smokepane/icons/$name";
        }

        File::ensureDirectoryExists(public_path('smokepane'));
        File::put(public_path('smokepane/addons.json'), json_encode(array_merge(self::config(), [
            'plugins' => $request->boolean('plugins'),
            'modpacks' => $request->boolean('modpacks'),
            'versions' => $request->boolean('versions'),
            'off' => array_values(array_diff(self::BUILTIN, (array) $request->input('on', []))),
            'custom' => $custom,
            'logo' => $logo,
        ])));
        $alert->success('Add-on settings saved.')->flash();

        return redirect()->route('admin.smokepane');
    }
}
