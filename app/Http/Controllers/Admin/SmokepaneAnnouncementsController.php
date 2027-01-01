<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Pterodactyl\Models\Node;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Smokepane\Announcements;

class SmokepaneAnnouncementsController extends Controller
{
    public function index()
    {
        return view('admin.smokepane-announcements', [
            'items' => Announcements::all(), 'nodes' => Node::query()->orderBy('name')->get(['id', 'name']),
        ]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $data = $request->validate([
            'items' => 'nullable|array|max:20',
            'items.*.id' => 'nullable|alpha_num|max:20',
            'items.*.title' => 'required|string|max:80',
            'items.*.message' => 'required|string|max:5000',
            'items.*.type' => 'required|in:info,warning,danger,success,custom',
            'items.*.color' => ['nullable', 'regex:/^#[0-9a-fA-F]{6}$/'],
            'items.*.scope' => 'nullable|in:everywhere,server',
            'items.*.button' => 'nullable|string|max:30',
            'items.*.mode' => 'required|in:' . implode(',', array_keys(Announcements::MODES)),
            'items.*.hours' => 'nullable|integer|between:1,720',
            'items.*.audience' => 'required|in:everyone,admins',
            'items.*.nodes' => 'nullable|array',
            'items.*.nodes.*' => 'integer|exists:nodes,id',
            'items.*.starts' => 'nullable|date',
            'items.*.ends' => 'nullable|date',
            'items.*.link' => 'nullable|url|starts_with:https://|max:300',
        ]);
        $old = collect(Announcements::all())->keyBy('id');

        Announcements::save(array_map(function ($a) use ($old) {
            $id = ($a['id'] ?? '') ?: Str::random(12);

            $reshow = !empty($a['reshow']);
            unset($a['reshow']);

            return [
                'id' => $id,
                'revision' => ($old[$id]['revision'] ?? 1) + (int) $reshow,
                'enabled' => !empty($a['enabled']),
                'hours' => (int) ($a['hours'] ?? 24) ?: 24,
                'nodes' => array_map('intval', $a['nodes'] ?? []),
            ] + $a + ['starts' => null, 'ends' => null, 'link' => '', 'color' => null, 'scope' => 'everywhere', 'button' => null];
        }, $this->merge($request, $data['items'] ?? [])));
        $alert->success('Announcements saved.')->flash();

        return redirect()->route('admin.smokepane.announcements');
    }

    /** Adds the checkboxes, which validation leaves out. */
    private function merge(Request $request, array $items): array
    {
        foreach ($items as $i => &$item) {
            $item['enabled'] = $request->boolean("items.$i.enabled");
            $item['reshow'] = $request->boolean("items.$i.reshow");
        }

        return array_values($items);
    }
}
