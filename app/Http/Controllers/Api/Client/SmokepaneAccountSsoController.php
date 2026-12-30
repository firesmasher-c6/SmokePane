<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Hash;
use Pterodactyl\Services\Smokepane\Sso;
use Pterodactyl\Services\Smokepane\SsoLinks;
use Pterodactyl\Exceptions\DisplayException;

class SmokepaneAccountSsoController extends ClientApiController
{
    public function index(Request $request): JsonResponse
    {
        $links = SsoLinks::forUser($request->user()->id);
        $saved = Sso::all();
        $out = [];
        foreach (Sso::PROVIDERS as $id => $preset) {
            $available = Sso::provider($id) !== null;
            // A switched-off provider stays listed while linked, so it can still be removed.
            if ($available || isset($links[$id])) {
                $name = $id === 'oidc' ? (($saved['oidc']['name'] ?? '') ?: 'SSO') : $preset['label'];
                $out[] = ['id' => $id, 'name' => $name, 'available' => $available, 'account' => $links[$id] ?? null];
            }
        }

        return new JsonResponse(['providers' => $out]);
    }

    public function store(Request $request, string $provider): JsonResponse
    {
        $this->confirm($request);
        if (!$p = Sso::provider($provider)) {
            throw new DisplayException('That sign-in method is not available.');
        }

        return new JsonResponse(['url' => Sso::authorizeUrl($request->session(), $provider, $p, $request->user()->id)]);
    }

    public function delete(Request $request, string $provider): JsonResponse
    {
        $this->confirm($request);
        SsoLinks::unlink($request->user()->id, $provider);

        return new JsonResponse([], JsonResponse::HTTP_NO_CONTENT);
    }

    /** Linking adds a way into the account, so it needs a browser session and the password. */
    private function confirm(Request $request): void
    {
        if (!$request->hasSession() || !Hash::check((string) $request->input('password'), $request->user()->password)) {
            throw new DisplayException('The password is incorrect.');
        }
    }
}
