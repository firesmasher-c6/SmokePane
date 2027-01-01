<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\User;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Subuser;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;

/** Rules built in the admin editor: when a linked user matches, give a Discord role or call a webhook. */
class SsoRules
{
    /** Condition => [label, whether it takes a number or text]. */
    public const CONDITIONS = [
        'linked' => ['Has a linked account', null],
        'owns_active' => ['Owns at least N active servers (not suspended)', 'number'],
        'owns_any' => ['Owns at least N servers', 'number'],
        'suspended' => ['Has a suspended server', null],
        'subuser' => ['Has a server shared with them', null],
        'two_factor' => ['Has two-step verification', null],
        'admin' => ['Is a panel administrator', null],
        'age' => ['Account is at least N days old', 'number'],
        'domain' => ['Email domain is', 'text'],
    ];

    private static function file(): string
    {
        return storage_path('app/smokepane-rules.json');
    }

    public static function config(): array
    {
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read(self::file());

        return array_merge(['token' => '', 'secret' => '', 'rules' => []], is_array($saved) ? $saved : []);
    }

    /** Empty secret fields keep what was saved before. */
    public static function save(array $rules, string $token, string $secret): void
    {
        $old = self::config();
        \Pterodactyl\Services\Smokepane\JsonFile::write(self::file(), json_encode([
            'token' => $token !== '' ? Crypt::encryptString($token) : $old['token'],
            'secret' => $secret !== '' ? Crypt::encryptString($secret) : $old['secret'],
            'rules' => $rules,
        ]), 0600);
        File::chmod(self::file(), 0600);
    }

    public static function matches(User $user, array $rule): bool
    {
        if (empty($rule['conditions'])) {
            return false;
        }
        $results = array_map(function ($c) use ($user) {
            $n = max(1, (int) ($c['value'] ?? 1));
            $owned = Server::query()->where('owner_id', $user->id);
            $ok = match ($c['type']) {
                'linked' => true,
                'owns_active' => $owned->whereNull('status')->count() >= $n,
                'owns_any' => $owned->count() >= $n,
                'suspended' => $owned->where('status', Server::STATUS_SUSPENDED)->exists(),
                'subuser' => Subuser::query()->where('user_id', $user->id)->exists(),
                'two_factor' => (bool) $user->use_totp,
                'admin' => (bool) $user->root_admin,
                'age' => $user->created_at->lte(now()->subDays($n)),
                'domain' => str_ends_with(strtolower($user->email), '@' . ltrim(strtolower((string) ($c['value'] ?? '')), '@')),
                default => null,
            };

            // An unknown condition never matches, even when negated.
            return $ok !== null && ($ok xor !empty($c['not']));
        }, $rule['conditions']);

        return ($rule['match'] ?? 'all') === 'any' ? in_array(true, $results, true) : !in_array(false, $results, true);
    }

    /**
     * Applies every rule to one user. With $revoke, treats every rule as not matching (used before unlinking).
     * Only changes are sent; a repeat is sent once a day in case the role was edited in Discord.
     */
    public static function sync(User $user, bool $revoke = false, ?string $only = null): array
    {
        $config = self::config();
        $links = DB::table('smokepane_sso_links')->where('user_id', $user->id)->pluck('subject', 'provider')->all();
        $targets = [];
        foreach ($config['rules'] as $rule) {
            $provider = $rule['action'] === 'discord' ? 'discord' : null;
            if (($provider && !isset($links[$provider])) || (!$provider && !$links) || ($only && ($provider ? $only !== 'discord' : count($links) > 1))) {
                continue;
            }
            $key = $rule['action'] === 'discord' ? "discord:{$rule['guild']}:{$rule['role']}" : "webhook:{$rule['url']}";
            // Rules with the same target are OR-ed, so they never undo each other.
            $targets[$key]['rule'] = $rule;
            $targets[$key]['want'] = ($targets[$key]['want'] ?? false) || (!$revoke && self::matches($user, $rule));
            $targets[$key]['remove'] = ($targets[$key]['remove'] ?? false) || !empty($rule['remove']);
        }

        $errors = [];
        foreach ($targets as $key => $target) {
            $rule = $target['rule'];
            $want = $target['want'];
            $cache = 'smokepane:rule:' . sha1($user->id . $key . json_encode($links));
            if (!$revoke && Cache::get($cache) === $want) {
                continue;
            }
            try {
                if ($rule['action'] === 'discord') {
                    if (!$want && !$target['remove']) {
                        continue;
                    }
                    if (!$config['token']) {
                        throw new \RuntimeException('No Discord bot token is saved.');
                    }
                    $url = "https://discord.com/api/v10/guilds/{$rule['guild']}/members/{$links['discord']}/roles/{$rule['role']}";
                    $request = Http::withHeaders([
                        'Authorization' => 'Bot ' . Crypt::decryptString($config['token']),
                        // Discord may block requests without this User-Agent format.
                        'User-Agent' => 'DiscordBot (' . config('app.url') . ', 1.7.0)',
                    ])->timeout(5);
                    $response = $want ? $request->withBody('', 'application/json')->put($url) : $request->delete($url);
                    // 10007: not in the Discord server yet. Try again later.
                    if ($response->status() === 404 && $response->json('code') === 10007) {
                        continue;
                    }
                    $response->throw();
                } else {
                    $body = json_encode(['user_id' => $user->id, 'username' => $user->username, 'matched' => $want, 'accounts' => $links]);
                    $headers = [];
                    if ($config['secret']) {
                        $headers['X-Signature'] = hash_hmac('sha256', $body, Crypt::decryptString($config['secret']));
                    }
                    Http::withHeaders($headers)->withoutRedirecting()->timeout(5)->withBody($body, 'application/json')->post($rule['url'])->throw();
                }
                Cache::put($cache, $want, now()->addDay());
            } catch (\Throwable $e) {
                Cache::forget($cache);
                report($e);
                $errors[] = $e instanceof \Illuminate\Http\Client\RequestException
                    ? "{$rule['action']} returned HTTP {$e->response->status()}"
                    : $e->getMessage();
            }
        }

        return $errors;
    }

    public static function syncAll(): array
    {
        $users = 0;
        $errors = [];
        foreach (DB::table('smokepane_sso_links')->distinct()->pluck('user_id') as $id) {
            if ($user = User::query()->find($id)) {
                ++$users;
                $errors = array_merge($errors, self::sync($user));
                // Stop when the API asks us to slow down; the next run continues.
                if (array_filter($errors, fn ($e) => str_contains($e, 'HTTP 429'))) {
                    break;
                }
            }
        }
        $result = ['time' => now()->toDateTimeString(), 'users' => $users, 'errors' => array_slice(array_values(array_unique($errors)), 0, 5)];
        Cache::forever('smokepane:rules:last', $result);

        return $result;
    }

    /** Runs after the response is sent, so a slow API never delays sign-in. */
    public static function later(int $userId): void
    {
        app()->terminating(function () use ($userId) {
            if ($user = User::query()->find($userId)) {
                self::sync($user);
            }
        });
    }
}
