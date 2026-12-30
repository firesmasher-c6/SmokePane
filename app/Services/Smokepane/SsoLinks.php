<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Database\QueryException;

/** Provider accounts a user has attached to their panel account. */
class SsoLinks
{
    private const TABLE = 'smokepane_sso_links';

    public static function forUser(int $userId): array
    {
        return DB::table(self::TABLE)->where('user_id', $userId)->pluck('label', 'provider')->all();
    }

    public static function user(string $provider, string $subject): ?User
    {
        $id = DB::table(self::TABLE)->where(compact('provider', 'subject'))->value('user_id');

        return $id ? User::query()->find($id) : null;
    }

    /** False when that provider account already belongs to another user. */
    public static function link(int $userId, string $provider, array $identity): bool
    {
        $owner = self::user($provider, $identity['subject']);
        if ($owner && $owner->id !== $userId) {
            return false;
        }
        self::revoke($userId, $provider, $identity['subject']);
        try {
            DB::table(self::TABLE)->updateOrInsert(
                ['user_id' => $userId, 'provider' => $provider],
                ['subject' => $identity['subject'], 'label' => $identity['label']]
            );
        } catch (QueryException $e) {
            // Another user claimed it between the check and the write.
            report($e);

            return false;
        }

        SsoRules::later($userId);

        return true;
    }

    /** Takes roles back from the linked account before it is removed or replaced. */
    private static function revoke(int $userId, string $provider, ?string $keep = null): void
    {
        $current = DB::table(self::TABLE)->where('user_id', $userId)->where('provider', $provider)->value('subject');
        if ($current !== null && $current !== $keep && ($user = User::query()->find($userId))) {
            SsoRules::sync($user, true, $provider);
        }
    }

    public static function unlink(int $userId, string $provider): void
    {
        self::revoke($userId, $provider);
        DB::table(self::TABLE)->where('user_id', $userId)->where('provider', $provider)->delete();
        SsoRules::later($userId);
    }
}
