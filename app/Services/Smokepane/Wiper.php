<?php

namespace Pterodactyl\Services\Smokepane;

use Carbon\Carbon;
use Pterodactyl\Models\Permission;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Backup;
use Pterodactyl\Services\Backups\InitiateBackupService;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Repositories\Wings\DaemonPowerRepository;
use Pterodactyl\Services\Servers\ReinstallServerService;

/** Runs a wipe one step at a time: stop, then wipe and reinstall, then install a version and start. */
class Wiper
{
    /** Files the server writes again with default settings on its next start. */
    private const CONFIGS = ['server.properties', 'bukkit.yml', 'spigot.yml', 'commands.yml', 'help.yml', 'permissions.yml', 'paper.yml', 'purpur.yml', 'pufferfish.yml', 'config'];

    public function __construct(
        private InitiateBackupService $backups,
        private DaemonFileRepository $files,
        private DaemonPowerRepository $power,
        private ReinstallServerService $reinstaller,
    ) {
    }

    public static function needs(array $actions): array
    {
        return array_merge(
            [Permission::ACTION_SCHEDULE_UPDATE, Permission::ACTION_CONTROL_STOP],
            !empty($actions['wipe']) || !empty($actions['configs']) ? [Permission::ACTION_FILE_DELETE] : [],
            !empty($actions['backup']) ? [Permission::ACTION_BACKUP_CREATE] : [],
            !empty($actions['reinstall']) ? [Permission::ACTION_SETTINGS_REINSTALL] : [],
            !empty($actions['version']) ? [Permission::ACTION_FILE_CREATE] : [],
            !empty($actions['start']) ? [Permission::ACTION_CONTROL_START] : [],
        );
    }

    /** Whether whoever last saved the wipe may still do everything in it. */
    private function permitted(object $wipe, Server $server, array $actions): bool
    {
        // With no saved creator there is nobody whose permissions can be checked.
        if (!($wipe->user_id ?? null)) {
            return false;
        }
        $user = \Pterodactyl\Models\User::query()->find($wipe->user_id);

        // Scheduled runs skip the role middleware, so apply its limit here.
        if ($user?->root_admin && ($role = Roles::of($user)) !== null && !in_array('servers.access', $role['perms'], true)) {
            $user->root_admin = false;
            $user->syncOriginalAttribute('root_admin');
        }

        return $user && collect(self::needs($actions))->every(fn ($permission) => $user->can($permission, $server));
    }

    /** Closes a run whose worker died, moving the schedule on so it does not start over at once. */
    public function interrupted(object $wipe): void
    {
        $this->finish($wipe, 'Failed: the run was interrupted.');
    }

    public function advance(object $wipe): void
    {
        $server = Server::query()->find($wipe->server_id);
        if (!$server) {
            DB::table('smokepane_wipes')->where('id', $wipe->id)->delete();

            return;
        }
        $actions = json_decode($wipe->actions, true);
        try {
            if ($server->status === 'suspended') {
                $this->finish($wipe, 'Skipped: the server is suspended.');
            } elseif (!$wipe->step) {
                if ($server->status !== null) {
                    $this->finish($wipe, 'Skipped: the server was busy.');

                    return;
                }
                if (!$this->permitted($wipe, $server, $actions)) {
                    $this->finish($wipe, 'Skipped: save the schedule again, or check the permissions of who saved it.');

                    return;
                }
                // One wipe at a time per server; this one runs after the other finishes.
                if (DB::table('smokepane_wipes')->where('server_id', $server->id)->where('id', '!=', $wipe->id)->whereNotNull('step')->exists()) {
                    return;
                }
                // Claim the run first, so two workers cannot both start it.
                if (!DB::table('smokepane_wipes')->where('id', $wipe->id)->whereNull('step')->update(['step' => 'wipe', 'step_at' => time()])) {
                    return;
                }
                // Marks the run as started, so that finishing it reconnects everyone.
                $wipe->step = 'wipe';
                WipeLock::disconnect($server);
                $this->power->setServer($server)->send('stop');
            } elseif ($wipe->step === 'wipe') {
                // Give the server time to save and stop, then force it.
                $state = app(\Pterodactyl\Repositories\Wings\DaemonServerRepository::class)->setServer($server)->getDetails()['state'] ?? 'offline';
                if ($state !== 'offline' && !$wipe->backup_id) {
                    if (time() - $wipe->step_at > 120) {
                        $this->power->setServer($server)->send('kill');
                    }

                    return;
                }
                // The stop and backup can take hours, so check again before anything is deleted.
                if (!$this->permitted($wipe, $server, $actions)) {
                    $this->finish($wipe, 'Skipped: save the schedule again, or check the permissions of who saved it.');

                    return;
                }
                // Nothing is deleted until the backup has finished successfully.
                if (!empty($actions['backup'])) {
                    if (!$wipe->backup_id) {
                        try {
                            $backup = $this->backups->handle($server, 'Before wipe: ' . $wipe->name);
                        } catch (\Throwable $e) {
                            report($e);
                            $this->finish($wipe, 'Failed: no backup could be made, so nothing was deleted.');

                            return;
                        }
                        DB::table('smokepane_wipes')->where('id', $wipe->id)->update(['backup_id' => $backup->id]);

                        return;
                    }
                    $backup = Backup::query()->find($wipe->backup_id);
                    if ($backup && !$backup->completed_at && time() - $wipe->step_at <= 10800) {
                        return;
                    }
                    if (!$backup || !$backup->completed_at || !$backup->is_successful) {
                        $this->finish($wipe, 'Failed: the backup did not finish, so nothing was deleted.');

                        return;
                    }
                }
                // The server may have been started again while the backup ran.
                if ($this->running($server)) {
                    // Allows for a three hour backup, then gives up on a server that cannot be killed.
                    if (time() - $wipe->step_at > 12600) {
                        $this->finish($wipe, 'Failed: the server would not stop, so nothing was deleted.');
                    }

                    return;
                }
                if (!DB::table('smokepane_wipes')->where('id', $wipe->id)->where('step', 'wipe')->update(['step' => 'finish', 'step_at' => time()])) {
                    return;
                }
                if (!empty($actions['wipe'])) {
                    $this->wipeFiles($server, $actions['keep'] ?? []);
                } elseif (!empty($actions['configs'])) {
                    $this->wipeFiles($server, $actions['keep'] ?? [], self::CONFIGS);
                }
                if (!empty($actions['reinstall'])) {
                    $this->reinstaller->handle($server);
                }
            } elseif (in_array($server->status, ['install_failed', 'reinstall_failed'], true)) {
                $this->finish($wipe, 'Failed: the egg install script did not finish.');
            } elseif ($server->status !== null) {
                if (time() - $wipe->step_at > 3600) {
                    $this->finish($wipe, 'Failed: reinstall took more than an hour.');
                }
            } else {
                if ($this->running($server)) {
                    if (time() - $wipe->step_at > 3600) {
                        $this->finish($wipe, 'Failed: the server would not stop after the wipe.');
                    }

                    return;
                }
                if (!DB::table('smokepane_wipes')->where('id', $wipe->id)->where('step', 'finish')->update(['step' => 'busy', 'step_at' => time()])) {
                    return;
                }
                if (!$this->permitted($wipe, $server, $actions)) {
                    $this->finish($wipe, 'Stopped: its creator no longer has permission.');

                    return;
                }
                if ($version = $actions['version'] ?? null) {
                    if (\Pterodactyl\Http\Middleware\SmokepaneSafePull::problem($version['url']) !== null) {
                        $this->finish($wipe, 'Failed: the download link is not allowed.');

                        return;
                    }
                    $this->files->setServer($server)->pull($version['url'], '/', ['filename' => $version['file'], 'foreground' => true]);
                }
                if (!empty($actions['start'])) {
                    $this->power->setServer($server)->send('start');
                }
                $this->finish($wipe, 'Completed.');
            }
        } catch (\Throwable $e) {
            report($e);
            $this->finish($wipe, 'Failed: could not reach the server or finish a step.');
        }
    }

    /** Kills a server that is not offline, so files are never changed under it. The next run carries on. */
    private function running(Server $server): bool
    {
        $state = app(\Pterodactyl\Repositories\Wings\DaemonServerRepository::class)->setServer($server)->getDetails()['state'] ?? 'offline';
        if ($state === 'offline') {
            return false;
        }
        $this->power->setServer($server)->send('kill');

        return true;
    }

    private function wipeFiles(Server $server, array $keep, ?array $only = null): void
    {
        $names = array_column($this->files->setServer($server)->getDirectory('/'), 'name');
        $names = array_values(array_diff($only ? array_intersect($names, $only) : $names, $keep, [RecycleBin::FOLDER]));
        if ($names) {
            $this->files->setServer($server)->deleteFiles('/', $names);
        }
    }

    private function finish(object $wipe, string $status): void
    {
        $next = $wipe->next_run_at;
        $enabled = (bool) $wipe->enabled;
        // A manual run before the due time leaves the schedule alone.
        if ($next && $next <= time()) {
            if ($wipe->frequency === 'once') {
                $next = null;
                $enabled = false;
            } else {
                $date = Carbon::createFromTimestamp($next, config('app.timezone'));
                $add = ['daily' => 'addDay', 'weekly' => 'addWeek', 'monthly' => 'addMonthNoOverflow'][$wipe->frequency];
                do {
                    $date->{$add}();
                } while ($date->timestamp <= time());
                $next = $date->timestamp;
            }
        }
        DB::table('smokepane_wipes')->where('id', $wipe->id)->update([
            'step' => null, 'step_at' => null, 'backup_id' => null, 'last_run_at' => time(), 'last_status' => $status,
            'next_run_at' => $next, 'enabled' => $enabled,
        ]);
        // Logins made during the run could only watch, so have them reconnect.
        if ($wipe->step && ($server = Server::query()->find($wipe->server_id))) {
            WipeLock::disconnect($server);
        }
    }
}
