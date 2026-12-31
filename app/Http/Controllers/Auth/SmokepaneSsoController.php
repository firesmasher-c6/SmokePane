<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Illuminate\Support\Facades\Auth;
use Pterodactyl\Events\Auth\DirectLogin;
use Pterodactyl\Services\Smokepane\Sso;
use Pterodactyl\Services\Smokepane\SsoLinks;
use Pterodactyl\Services\Smokepane\SsoRules;
use Illuminate\Http\RedirectResponse;
use Pterodactyl\Http\Controllers\Controller;

/** Signs in an existing account that is linked, or whose email the provider has verified. It never creates accounts. */
class SmokepaneSsoController extends Controller
{
    public function redirect(Request $request, string $provider): RedirectResponse
    {
        if (Auth::check()) {
            return redirect('/');
        }
        if (!$p = Sso::provider($provider)) {
            return $this->fail('unavailable');
        }

        return redirect()->away(Sso::authorizeUrl($request->session(), $provider, $p));
    }

    /** Shared by sign-in and account linking, so providers keep one redirect URL. */
    public function callback(Request $request, string $provider): RedirectResponse
    {
        $saved = $request->session()->pull("sso_state.$provider");
        $link = $saved['link'] ?? null;
        $failed = fn () => $link ? $this->account('failed') : $this->fail('failed');
        $p = Sso::provider($provider);
        if (!$p || !isset($saved['state']) || !hash_equals($saved['state'], (string) $request->query('state')) || !$request->query('code')) {
            return $failed();
        }
        // A link only completes for the same user who started it.
        if ($link && Auth::id() !== $link) {
            return $failed();
        }
        if (!$link && Auth::check()) {
            return redirect('/');
        }
        try {
            $identity = Sso::identity($provider, $p, (string) $request->query('code'));
        } catch (\Throwable $e) {
            report($e);

            return $failed();
        }
        if (!$identity) {
            return $failed();
        }
        if ($link) {
            return $this->account(SsoLinks::link($link, $provider, $identity) ? 'linked' : 'taken');
        }

        // A linked account wins; otherwise fall back to the verified email address.
        $user = SsoLinks::user($provider, $identity['subject']);
        // Administrators and custom providers need an explicit link first.
        if (!$user && $identity['email'] && $provider !== 'oidc') {
            $user = User::query()->where('email', $identity['email'])->where('root_admin', false)->first();
        }
        if (!$user) {
            return $this->fail('no_account');
        }
        // SSO must not become a way around two-factor authentication.
        if ($user->use_totp) {
            return $this->fail('two_factor');
        }
        $request->session()->remove('auth_confirmation_token');
        $request->session()->regenerate();
        Auth::guard()->login($user, true);
        event(new DirectLogin($user, true));
        SsoRules::later($user->id);

        return redirect('/');
    }

    private function account(string $result): RedirectResponse
    {
        return redirect("/account?sso=$result");
    }

    private function fail(string $code): RedirectResponse
    {
        return redirect("/auth/login?sso_error=$code");
    }
}
