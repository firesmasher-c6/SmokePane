<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\RateLimiter;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Users\UserCreationService;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;

/**
 * Self sign-up. No password is taken here: the panel emails a setup link, which proves the address
 * is the user's. Billing systems such as Paymenter match accounts by email, so this must not be skipped.
 */
class SmokepaneRegisterController extends Controller
{
    public function __construct(private UserCreationService $users)
    {
    }

    public function store(Request $request): JsonResponse
    {
        $config = SmokepaneController::config();
        abort_unless(!empty($config['registration']) && empty($config['signup_url']), 404);

        $request->merge(['email' => Str::lower(trim((string) $request->input('email')))]);
        $data = $request->validate([
            'email' => 'required|email|max:191',
            'name_first' => 'required|string|max:191',
            'name_last' => 'required|string|max:191',
        ]);

        // Checked first, so one address cannot use up everyone's sign-ups.
        $own = 'smokepane-register:' . $request->ip();
        if (RateLimiter::tooManyAttempts($own, 5)) {
            throw new DisplayException('Too many sign-ups from your address. Try again later.');
        }
        RateLimiter::hit($own, 3600);

        // A cap across all addresses, so changing IP cannot turn this into a mail flood.
        if (RateLimiter::tooManyAttempts('smokepane-register', 30)) {
            throw new DisplayException('Too many sign-ups right now. Try again later.');
        }
        RateLimiter::hit('smokepane-register', 3600);

        // The same answer either way, so the form does not reveal who has an account.
        if (!User::query()->where('email', $data['email'])->exists()) {
            // Made from the address, so the form cannot be used to test which usernames exist.
            $name = substr(preg_replace('/[^a-z0-9]/', '', Str::before($data['email'], '@')), 0, 20) ?: 'user';
            $this->users->handle($data + ['username' => $name . '_' . Str::lower(Str::random(6)), 'root_admin' => false]);
        } else {
            // Takes about as long as creating an account.
            Hash::make(Str::random(30));
        }

        return new JsonResponse(['message' => 'Check your email for a link to set your password. Already registered? Use "Forgot password".']);
    }
}
