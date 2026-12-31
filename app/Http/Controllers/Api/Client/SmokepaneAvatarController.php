<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

/** The signed-in user's Gravatar, the same picture the stock admin panel uses. */
class SmokepaneAvatarController extends ClientApiController
{
    public function show(Request $request): RedirectResponse
    {
        return redirect()->away('https://www.gravatar.com/avatar/' . md5(strtolower($request->user()->email)) . '?s=80&d=identicon');
    }
}
