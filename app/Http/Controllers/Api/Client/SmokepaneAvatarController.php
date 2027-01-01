<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Pterodactyl\Models\User;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

/** One picture per user, used everywhere the theme shows a profile picture. */
class SmokepaneAvatarController extends ClientApiController
{
    public function show(Request $request, ?string $uuid = null): Response
    {
        $user = $uuid ? User::query()->where('uuid', $uuid)->firstOrFail() : $request->user();

        // Fetched here: a redirect would hand the viewer the hash of another user's email.
        $url = self::url($user);
        $image = Cache::remember('smokepane-avatar:' . md5($url), 3600, function () use ($url) {
            $response = Http::timeout(10)->get($url)->throw();

            return [base64_encode($response->body()), $response->header('Content-Type')];
        });

        return response(base64_decode($image[0]), 200, ['Content-Type' => $image[1], 'Cache-Control' => 'private, max-age=3600']);
    }

    public static function url(User $user): string
    {
        $own = \Pterodactyl\Http\Controllers\Admin\SmokepaneController::config()['gravatar'] ?? false;

        return 'https://www.gravatar.com/avatar/' . md5($own ? strtolower($user->email) : $user->uuid) . '?s=80&d=identicon';
    }
}
