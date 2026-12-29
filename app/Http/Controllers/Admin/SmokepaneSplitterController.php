<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Pterodactyl\Models\Egg;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Smokepane\SplitService;

class SmokepaneSplitterController extends Controller
{
    public function index(Request $request)
    {
        $search = (string) $request->query('search', '');
        $servers = Server::query()->with('user')
            ->whereNotIn('id', DB::table('smokepane_splits')->select('server_id'))
            ->when($search !== '', fn ($q) => $q->where(fn ($w) => $w->where('name', 'like', "%$search%")->orWhere('uuidShort', $search)))
            ->orderBy('name')->paginate(25)->appends(['search' => $search]);

        return view('admin.smokepane-splitter', [
            'settings' => SplitService::settings(),
            'eggs' => Egg::query()->with('nest')->orderBy('nest_id')->orderBy('name')->get(),
            'servers' => $servers,
            'search' => $search,
            'limits' => DB::table('smokepane_split_limits')->pluck('splits', 'server_id'),
            'used' => DB::table('smokepane_splits')->selectRaw('parent_id, count(*) as total')->groupBy('parent_id')->pluck('total', 'parent_id'),
        ]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $data = $request->validate([
            'default' => 'required|integer|min:0|max:100',
            'memory' => 'required|integer|min:1',
            'cpu' => 'required|integer|min:1',
            'disk' => 'required|integer|min:1',
            'databases' => 'required|integer|min:0',
            'allocations' => 'required|integer|min:0',
            'backups' => 'required|integer|min:0',
            'eggs' => 'nullable|array',
            'eggs.*' => 'integer|exists:eggs,id',
        ]);
        $data['eggs'] = array_map('intval', $data['eggs'] ?? []);
        foreach ($data as $key => $value) {
            $data[$key] = is_array($value) ? $value : (int) $value;
        }

        File::ensureDirectoryExists(public_path('smokepane'));
        File::put(public_path('smokepane/addons.json'), json_encode(array_merge(
            SmokepaneController::config(),
            ['splitter' => $request->boolean('enabled'), 'split' => $data]
        )));
        $alert->success('Server Splitter settings saved.')->flash();

        return redirect()->route('admin.smokepane.splitter');
    }

    public function assign(Request $request, AlertsMessageBag $alert)
    {
        $data = $request->validate(['splits' => 'required|array', 'splits.*' => 'nullable|integer|min:0|max:100']);
        foreach ($data['splits'] as $id => $value) {
            if (!Server::query()->whereKey((int) $id)->exists()) {
                continue;
            }
            if (is_null($value) || $value === '') {
                DB::table('smokepane_split_limits')->where('server_id', (int) $id)->delete();
            } else {
                DB::table('smokepane_split_limits')->updateOrInsert(['server_id' => (int) $id], ['splits' => (int) $value]);
            }
        }
        $alert->success('Splits assigned.')->flash();

        return back();
    }
}
