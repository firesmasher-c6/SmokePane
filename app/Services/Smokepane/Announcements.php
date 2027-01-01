<?php

namespace Pterodactyl\Services\Smokepane;

use Carbon\Carbon;
use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;

class Announcements
{
    private const TABLE = 'smokepane_announcement_dismissals';

    /** How a banner may be closed. */
    public const MODES = [
        'forever' => 'Dismiss, then never show again',
        'snooze' => 'Dismiss, then show again later',
        'session' => 'Dismiss until the browser tab is closed',
        'sticky' => 'Cannot be dismissed',
    ];

    private static function file(): string
    {
        return storage_path('app/smokepane-announcements.json');
    }

    public static function all(): array
    {
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read(self::file());

        return is_array($saved) ? $saved : [];
    }

    public static function save(array $items): void
    {
        File::replace(self::file(), json_encode(array_values($items)), 0600);
    }

    public static function visibleTo(User $user, ?string $server = null): array
    {
        $dismissed = DB::table(self::TABLE)->where('user_id', $user->id)->pluck('until', 'announcement')->all();
        $nodes = null;
        // The node of the server being viewed; null away from server pages or without access to it.
        $here = null;
        if ($server) {
            $query = $user->root_admin ? Server::query() : $user->accessibleServers();
            $here = $query->where('servers.uuidShort', $server)->value('servers.node_id');
        }

        return array_values(array_filter(self::all(), function ($a) use ($user, $dismissed, &$nodes, $here) {
            if (empty($a['enabled'])
                || (!empty($a['starts']) && Carbon::parse($a['starts'])->isFuture())
                || (!empty($a['ends']) && Carbon::parse($a['ends'])->isPast())
                || ($a['audience'] === 'admins' && !$user->root_admin)) {
                return false;
            }
            if (($a['scope'] ?? 'everywhere') === 'server') {
                if ($here === null || (!empty($a['nodes']) && !in_array((int) $here, $a['nodes'], true))) {
                    return false;
                }
            } elseif (!empty($a['nodes'])) {
                $nodes ??= $user->accessibleServers()->pluck('servers.node_id')->all();
                if (!array_intersect($a['nodes'], $nodes)) {
                    return false;
                }
            }
            $key = self::key($a);
            // A null "until" means dismissed for good.
            $closed = array_key_exists($key, $dismissed) && ($dismissed[$key] === null || $dismissed[$key] > time());

            return $a['mode'] === 'sticky' || !$closed;
        }));
    }

    /** Raising the revision shows an announcement again to people who dismissed it. */
    public static function key(array $a): string
    {
        return $a['id'] . ':' . ($a['revision'] ?? 1);
    }

    public static function dismiss(User $user, string $id): void
    {
        foreach (self::all() as $a) {
            if ($a['id'] !== $id || !in_array($a['mode'], ['forever', 'snooze'], true)) {
                continue;
            }
            DB::table(self::TABLE)->updateOrInsert(
                ['user_id' => $user->id, 'announcement' => self::key($a)],
                ['until' => $a['mode'] === 'snooze' ? time() + $a['hours'] * 3600 : null]
            );
        }
    }
}
