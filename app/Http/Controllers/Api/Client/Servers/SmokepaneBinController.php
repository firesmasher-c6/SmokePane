<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Models\Permission;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Services\Smokepane\RecycleBin;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneBinController extends ClientApiController
{
    public function index(Request $request, Server $server, RecycleBin $bin): array
    {
        abort_unless($request->user()->can(Permission::ACTION_FILE_READ, $server), 403);

        return ['ready' => $bin->ready($server), 'days' => RecycleBin::days(), 'items' => $bin->items($server)];
    }

    public function restore(Request $request, Server $server, RecycleBin $bin): array
    {
        return $this->apply($request, $server, $bin, Permission::ACTION_FILE_CREATE, true);
    }

    public function delete(Request $request, Server $server, RecycleBin $bin): array
    {
        return $this->apply($request, $server, $bin, Permission::ACTION_FILE_DELETE, false);
    }

    private function apply(Request $request, Server $server, RecycleBin $bin, string $permission, bool $restore): array
    {
        abort_unless($request->user()->can($permission, $server), 403);
        $data = $request->validate([
            'items' => 'required|array|max:1000',
            'items.*' => ['required', 'string', 'regex:/^sp[a-z0-9]{20}:\d+$/'],
        ]);
        // One change to a server's bin at a time, so two requests cannot move the same folder.
        $lock = Cache::lock("smokepane-bin:$server->id", 120);
        abort_unless($lock->get(), 409, 'The trash bin is busy. Try again in a moment.');
        try {
            $failed = $bin->take($server, $data['items'], $restore);
        } finally {
            $lock->release();
        }
        Activity::event($restore ? 'server:file.rename' : 'server:file.delete')
            ->property('directory', '/')->property('files', $data['items'])->log();

        return ['failed' => $failed];
    }
}
