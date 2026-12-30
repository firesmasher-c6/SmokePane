<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Services\Smokepane\Roles;
use Pterodactyl\Http\Controllers\Controller;

class SmokepaneRolesController extends Controller
{
    private function superOnly(Request $request): void
    {
        abort_unless($request->user()->root_admin && Roles::of($request->user()) === null, 403);
    }

    public function index(Request $request)
    {
        $this->superOnly($request);

        return view('admin.smokepane-roles', Roles::config() + [
            'admins' => User::query()->where('root_admin', true)->orderBy('username')->get(),
        ]);
    }

    public function update(Request $request, AlertsMessageBag $alert)
    {
        $this->superOnly($request);
        $data = $request->validate([
            'roles' => 'nullable|array|max:25',
            'roles.*.name' => 'required|string|max:40',
            'roles.*.perms' => 'nullable|array',
            'roles.*.perms.*' => 'string|in:' . implode(',', Roles::keys()),
            'assign' => 'nullable|array',
            'assign.*' => 'nullable|string|max:40',
        ]);

        $roles = [];
        foreach ($data['roles'] ?? [] as $id => $role) {
            $id = str_starts_with((string) $id, 'r') ? (string) $id : 'r' . Str::random(8);
            $perms = $role['perms'] ?? [];
            // Nothing in a group works without seeing it.
            foreach ($perms as $perm) {
                $perms[] = explode('.', $perm)[0] . '.read';
            }
            $roles[$id] = ['name' => $role['name'], 'perms' => array_values(array_unique($perms))];
        }

        $old = Roles::config()['users'];
        $users = [];
        foreach (User::query()->where('root_admin', true)->pluck('id') as $userId) {
            $id = $data['assign'][$userId] ?? '';
            // Deleting a role leaves its members with no access, never with full access.
            if ($userId !== $request->user()->id && $id !== '' && (isset($roles[$id]) || ($old[$userId] ?? null) === $id)) {
                $users[$userId] = $id;
            }
        }

        Roles::save($roles, $users);
        $alert->success('Roles saved.')->flash();

        return redirect()->route('admin.smokepane.roles');
    }
}
