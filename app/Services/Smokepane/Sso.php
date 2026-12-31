<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Str;
use Illuminate\Contracts\Session\Session;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;

/** OAuth sign-in settings and provider calls. Secrets stay in storage/, never in public/. */
class Sso
{
    public const PROVIDERS = [
        'google' => ['label' => 'Google', 'authorize' => 'https://accounts.google.com/o/oauth2/v2/auth',
            'token' => 'https://oauth2.googleapis.com/token', 'userinfo' => 'https://openidconnect.googleapis.com/v1/userinfo', 'scope' => 'openid email'],
        'discord' => ['label' => 'Discord', 'authorize' => 'https://discord.com/oauth2/authorize',
            'token' => 'https://discord.com/api/oauth2/token', 'userinfo' => 'https://discord.com/api/users/@me', 'scope' => 'identify email'],
        'github' => ['label' => 'GitHub', 'authorize' => 'https://github.com/login/oauth/authorize',
            'token' => 'https://github.com/login/oauth/access_token', 'userinfo' => 'https://api.github.com/user/emails', 'scope' => 'user:email'],
        'oidc' => ['label' => 'Custom (OpenID Connect)', 'authorize' => '', 'token' => '', 'userinfo' => '', 'scope' => 'openid email'],
    ];

    private static function file(): string
    {
        return storage_path('app/smokepane-sso.json');
    }

    public static function all(): array
    {
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read(self::file());

        return is_array($saved) ? $saved : [];
    }

    /** Saves the admin form and returns the public list the login page shows. */
    public static function save(array $input): array
    {
        $old = self::all();
        $out = $public = [];
        foreach (self::PROVIDERS as $id => $preset) {
            $row = $input[$id] ?? [];
            $secret = trim((string) ($row['secret'] ?? ''));
            $item = [
                'enabled' => !empty($row['enabled']),
                'client_id' => trim((string) ($row['client_id'] ?? '')),
                'secret' => $secret !== '' ? Crypt::encryptString($secret) : ($old[$id]['secret'] ?? ''),
            ];
            if ($id === 'oidc') {
                foreach (['name', 'authorize', 'token', 'userinfo'] as $key) {
                    $item[$key] = trim((string) ($row[$key] ?? ''));
                }
            }
            $out[$id] = $item;
            if (self::ready($id, $item)) {
                $public[] = ['id' => $id, 'name' => $id === 'oidc' ? ($item['name'] ?: 'SSO') : $preset['label']];
            }
        }
        \Pterodactyl\Services\Smokepane\JsonFile::write(self::file(), json_encode($out), 0600);
        File::chmod(self::file(), 0600);

        return $public;
    }

    private static function ready(string $id, array $item): bool
    {
        $urls = $id !== 'oidc' || ($item['authorize'] && $item['token'] && $item['userinfo']);

        return $item['enabled'] && $item['client_id'] && $item['secret'] && $urls;
    }

    public static function provider(string $id): ?array
    {
        $item = self::all()[$id] ?? null;
        if (!isset(self::PROVIDERS[$id]) || !$item || !self::ready($id, $item)) {
            return null;
        }

        return array_merge(self::PROVIDERS[$id], array_filter($item));
    }

    public static function redirectUri(string $id): string
    {
        return rtrim(config('app.url'), '/') . "/auth/sso/$id/callback";
    }

    /** The provider account behind this code: stable id, verified email (or null) and a display name. */
    public static function identity(string $id, array $p, string $code): ?array
    {
        $token = Http::asForm()->acceptJson()->timeout(15)->post($p['token'], [
            'grant_type' => 'authorization_code',
            'code' => $code,
            'client_id' => $p['client_id'],
            'client_secret' => Crypt::decryptString($p['secret']),
            'redirect_uri' => self::redirectUri($id),
        ])->throw()->json('access_token');
        if (!$token) {
            return null;
        }
        $data = Http::withToken($token)->acceptJson()->timeout(15)->get($p['userinfo'])->throw()->json();
        $email = null;

        if ($id === 'github') {
            foreach ((array) $data as $row) {
                if (!empty($row['primary']) && !empty($row['verified'])) {
                    $email = $row['email'];
                }
            }
            // The email list carries no account id, so ask for the profile too.
            $data = Http::withToken($token)->acceptJson()->timeout(15)->get('https://api.github.com/user')->throw()->json();
            $subject = $data['id'] ?? null;
            $label = $data['login'] ?? $email;
        } else {
            $verified = $data[$id === 'discord' ? 'verified' : 'email_verified'] ?? false;
            if (filter_var($verified, FILTER_VALIDATE_BOOLEAN)) {
                $email = $data['email'] ?? null;
            }
            $subject = $data[$id === 'discord' ? 'id' : 'sub'] ?? null;
            $label = $id === 'discord' ? ($data['username'] ?? $email) : ($data['email'] ?? $data['name'] ?? null);
        }
        if ((string) $subject === '') {
            return null;
        }

        return ['subject' => (string) $subject, 'email' => $email, 'label' => Str::limit((string) ($label ?? $subject), 180, '')];
    }

    /** Starts a sign-in (or, with a user id, a link) and returns the provider URL. */
    public static function authorizeUrl(Session $session, string $id, array $p, ?int $linkUserId = null): string
    {
        $state = Str::random(40);
        $session->put("sso_state.$id", ['state' => $state, 'link' => $linkUserId]);
        $query = http_build_query([
            'response_type' => 'code',
            'client_id' => $p['client_id'],
            'redirect_uri' => self::redirectUri($id),
            'scope' => $p['scope'],
            'state' => $state,
        ]);

        return $p['authorize'] . (str_contains($p['authorize'], '?') ? '&' : '?') . $query;
    }
}
