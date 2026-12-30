<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Services\Smokepane\Turnstile;
use Pterodactyl\Exceptions\DisplayException;

class SmokepaneTurnstile
{
    public function handle(Request $request, Closure $next): mixed
    {
        if (!Turnstile::active()) {
            return $next($request);
        }
        $token = (string) $request->header('X-Turnstile-Token');
        $passed = false;
        if ($token !== '' && strlen($token) <= 2048) {
            try {
                $passed = Http::asForm()->timeout(10)->post('https://challenges.cloudflare.com/turnstile/v0/siteverify', [
                    'secret' => Crypt::decryptString(Turnstile::config()['secret']),
                    'response' => $token,
                    'remoteip' => $request->ip(),
                ])->throw()->json('success') === true;
            } catch (\Throwable $e) {
                report($e);
            }
        }
        if (!$passed) {
            throw new DisplayException('The security check did not pass. Complete it and try again.');
        }

        return $next($request);
    }
}
