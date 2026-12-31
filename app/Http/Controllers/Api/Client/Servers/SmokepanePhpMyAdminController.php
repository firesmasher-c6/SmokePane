<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Support\Str;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Database;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Services\Smokepane\PhpMyAdmin;
use Pterodactyl\Contracts\Extensions\HashidsInterface;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepanePhpMyAdminController extends ClientApiController
{
    public function index(): JsonResponse
    {
        return new JsonResponse(['enabled' => PhpMyAdmin::enabled()]);
    }

    public function store(Request $request, Server $server, string $databaseId): JsonResponse
    {
        abort_unless(PhpMyAdmin::enabled(), 404);
        abort_unless($request->user()->can('database.read', $server) && $request->user()->can('database.view_password', $server), 403);
        $database = Database::query()->where('server_id', $server->id)
            ->findOrFail(app(HashidsInterface::class)->decodeFirst($databaseId, 0));

        // Single use and short lived. The password itself never reaches the browser.
        $token = Str::random(64);
        Cache::put('smokepane-pma:' . hash('sha256', $token), $database->id, 60);

        return (new JsonResponse(['url' => PhpMyAdmin::config()['url'] . '/smokepane-signon.php', 'token' => $token]))
            ->header('Cache-Control', 'no-store');
    }
}
