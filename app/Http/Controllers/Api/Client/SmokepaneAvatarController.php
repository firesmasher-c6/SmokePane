<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\RedirectResponse;

/** The signed-in user's Gravatar, the same picture the stock admin panel uses. */
class SmokepaneAvatarController extends ClientApiController
{
    public function show(Request $request): RedirectResponse
    {
        return redirect()->away('https://www.gravatar.com/avatar/' . (\Pterodactyl\Http\Controllers\Admin\SmokepaneController::config()['gravatar'] ?? false
            ? md5(strtolower($request->user()->email)) : md5($request->user()->uuid)) . '?s=80&d=identicon');
    }
}
