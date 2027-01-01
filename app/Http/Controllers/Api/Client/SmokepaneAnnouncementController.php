<?php

namespace Pterodactyl\Http\Controllers\Api\Client;

use Illuminate\Http\Request;
use Pterodactyl\Services\Smokepane\Announcements;

class SmokepaneAnnouncementController extends ClientApiController
{
    public function index(Request $request): array
    {
        return ['data' => array_map(fn ($a) => [
            'id' => $a['id'],
            'key' => Announcements::key($a),
            'title' => $a['title'],
            'message' => $a['message'],
            'type' => $a['type'],
            'mode' => $a['mode'],
            'link' => $a['link'] ?? '',
            'button' => $a['button'] ?? '',
            'color' => $a['type'] === 'custom' ? ($a['color'] ?? '') : '',
        ], Announcements::visibleTo($request->user(), $request->string('server')->toString() ?: null))];
    }

    public function dismiss(Request $request, string $id)
    {
        Announcements::dismiss($request->user(), $id);

        return response()->noContent();
    }
}
