<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Repositories\Wings\DaemonRevocationRepository;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;

/** Whether a wipe is running on a server, which makes it read-only for everyone in the client area and SFTP. */
class WipeLock
{
    public static function locked(Server $server): bool
    {
        // With the add-on off nothing advances a wipe, and an old step means the scheduler stopped.
        return SmokepaneController::config()['wiper']
            && Schema::hasTable('smokepane_wipes')
            && DB::table('smokepane_wipes')->where('server_id', $server->id)->whereNotNull('step')
                ->where('step_at', '>', time() - 14400)->exists();
    }

    /** Disconnects open consoles and SFTP sessions, so they reconnect with the permissions that apply now. */
    public static function disconnect(Server $server): void
    {
        $users = User::query()->where('root_admin', true)->orWhere('id', $server->owner_id)
            ->orWhereIn('id', $server->subusers()->pluck('user_id'))->get();
        foreach ($users as $user) {
            rescue(fn () => app(DaemonRevocationRepository::class)->setServer($server)->deauthorize($user->uuid, [$server->uuid]));
        }
    }
}
