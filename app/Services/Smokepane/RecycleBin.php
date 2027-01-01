<?php

namespace Pterodactyl\Services\Smokepane;

use Carbon\Carbon;
use Illuminate\Support\Str;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Exceptions\Http\Connection\DaemonConnectionException;

/**
 * Deleted files move to .smokepane-bin, which Wings' file denylist hides from the file manager and SFTP.
 * Each deletion is one folder inside it, so the files sit deep enough to be denied.
 */
class RecycleBin
{
    public const FOLDER = '.smokepane-bin';

    private const TABLE = 'smokepane_bin';

    public static function enabled(): bool
    {
        // Without the table a deleted file could not be listed or restored.
        return (SmokepaneController::config()['bin'] ?? true) && Schema::hasTable(self::TABLE);
    }

    public static function days(): int
    {
        return max(1, min(90, (int) (SmokepaneController::config()['bin_days'] ?? 3)));
    }

    /** Whether a path matches one of the admin's delete-at-once patterns, by name or from the server root. */
    public static function skipped(string $path): bool
    {
        $path = trim($path, '/');
        foreach (preg_split('/\R/', (string) (SmokepaneController::config()['bin_skip'] ?? ''), -1, PREG_SPLIT_NO_EMPTY) as $pattern) {
            $pattern = trim(trim($pattern), '/');
            if ($pattern !== '' && fnmatch($pattern, str_contains($pattern, '/') ? $path : basename($path))) {
                return true;
            }
        }

        return false;
    }

    /** Added whether or not the add-on is on, so what is already binned stays hidden. */
    public static function denylist(?array $egg): array
    {
        return array_merge($egg ?? [], [
            '/' . self::FOLDER,
            '!/' . self::FOLDER . '/sp*',
            '/' . self::FOLDER . '/*/*',
        ]);
    }

    /** False when this server's daemon is not enforcing the denylist, so nothing would be hidden. */
    public function ready(Server $server): bool
    {
        rescue(fn () => app(DaemonServerRepository::class)->setServer($server)->sync());
        try {
            app(DaemonFileRepository::class)->setServer($server)->getContent(self::FOLDER . '/sp0/probe');
        } catch (DaemonConnectionException $e) {
            return $e->getStatusCode() === 403;
        } catch (\Exception $e) {
            return false;
        }

        return false;
    }

    public function trash(Server $server, string $root, array $files): void
    {
        $id = 'sp' . strtolower(Str::random(20));
        $stage = ".smokepane-stage-$id";
        $root = trim($root, '/');
        $moves = [];
        foreach ($files as $file) {
            $file = trim($file, '/');
            $moves[] = ['from' => ltrim("$root/$file", '/'), 'to' => "$stage/$file"];
        }
        $repository = app(DaemonFileRepository::class)->setServer($server);
        $bin = self::FOLDER . "/$id";
        // Recorded first, so nothing is ever moved without a way back.
        DB::table(self::TABLE)->insert([
            'server_id' => $server->id, 'folder' => $id,
            'paths' => json_encode(array_map(fn ($m) => ['from' => $m['from'], 'name' => substr($m['to'], strlen($stage) + 1)], $moves)), 'created_at' => Carbon::now(),
        ]);
        try {
            $repository->renameFiles('/', $moves);
            $repository->renameFiles('/', [['from' => $stage, 'to' => $bin]]);
        } catch (\Throwable $e) {
            rescue(fn () => $repository->renameFiles('/', array_map(fn ($m) => ['from' => $m['to'], 'to' => $m['from']], $moves)));
            DB::table(self::TABLE)->where('folder', $id)->delete();
            throw $e;
        }
    }

    /** Older rows hold only the original path, where the name in the bin is its last part. */
    private static function entries(string $paths): array
    {
        return array_map(fn ($p) => is_array($p) ? $p : ['from' => $p, 'name' => basename($p)], json_decode($paths, true) ?: []);
    }

    public function items(Server $server): array
    {
        $items = [];
        foreach (DB::table(self::TABLE)->where('server_id', $server->id)->orderByDesc('id')->get() as $row) {
            $deleted = Carbon::parse($row->created_at);
            foreach (self::entries($row->paths) as $i => $entry) {
                $items[] = [
                    'id' => "$row->folder:$i", 'path' => $entry['from'],
                    'deleted' => $deleted->toIso8601String(), 'expires' => $deleted->copy()->addDays(self::days())->toIso8601String(),
                ];
            }
        }

        return $items;
    }

    /**
     * Restores or permanently deletes items. The bin folder is moved out of the denied path first,
     * the same way it went in. Returns the original paths that could not be handled.
     */
    public function take(Server $server, array $ids, bool $restore): array
    {
        $wanted = [];
        foreach ($ids as $id) {
            [$folder, $i] = explode(':', $id);
            $wanted[$folder][(int) $i] = true;
        }
        $repository = app(DaemonFileRepository::class)->setServer($server);
        $rows = DB::table(self::TABLE)->where('server_id', $server->id)->whereIn('folder', array_keys($wanted))->get();
        $failed = [];
        foreach ($rows as $row) {
            $entries = self::entries($row->paths);
            $picked = array_intersect_key($entries, $wanted[$row->folder]);
            $bin = self::FOLDER . "/$row->folder";
            $record = DB::table(self::TABLE)->where('id', $row->id);
            if (!$restore && count($picked) === count($entries)) {
                $repository->deleteFiles('/', [$bin]);
                $record->delete();
                continue;
            }
            $stage = ".smokepane-stage-$row->folder";
            $repository->renameFiles('/', [['from' => $bin, 'to' => $stage]]);
            try {
                foreach ($picked as $i => $entry) {
                    try {
                        if ($restore) {
                            $repository->renameFiles('/', [['from' => "$stage/{$entry['name']}", 'to' => $entry['from']]]);
                        } else {
                            $repository->deleteFiles('/', ["$stage/{$entry['name']}"]);
                        }
                        unset($entries[$i]);
                    } catch (\Exception $e) {
                        report($e);
                        $failed[] = $entry['from'];
                    }
                }
            } finally {
                if ($entries) {
                    $repository->renameFiles('/', [['from' => $stage, 'to' => $bin]]);
                    // Keys are kept, so an id held by another open tab never points at a different item.
                    $record->update(['paths' => json_encode((object) $entries)]);
                } else {
                    rescue(fn () => $repository->deleteFiles('/', [$stage]));
                    $record->delete();
                }
            }
        }

        return $failed;
    }

    public function clean(): void
    {
        $old = DB::table(self::TABLE)->where('created_at', '<', Carbon::now()->subDays(self::days()))->orderBy('id')->get();
        foreach ($old->groupBy('server_id') as $serverId => $rows) {
            $server = Server::query()->find($serverId);
            try {
                if ($server) {
                    app(DaemonFileRepository::class)->setServer($server)
                        ->deleteFiles('/', $rows->map(fn ($row) => self::FOLDER . '/' . $row->folder)->take(500)->values()->all());
                }
                DB::table(self::TABLE)->whereIn('id', $rows->take(500)->pluck('id'))->delete();
            } catch (\Exception $e) {
                report($e); // Tried again on the next run.
            }
        }
    }
}
