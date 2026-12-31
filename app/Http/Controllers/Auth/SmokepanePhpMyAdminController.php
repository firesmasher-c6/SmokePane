<?php

namespace Pterodactyl\Http\Controllers\Auth;

use Illuminate\Http\Request;
use Pterodactyl\Models\Database;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Http\Controllers\Controller;
use Illuminate\Contracts\Encryption\Encrypter;
use Pterodactyl\Services\Smokepane\PhpMyAdmin;

/** Called by the phpMyAdmin sign-on script, never by a browser. */
class SmokepanePhpMyAdminController extends Controller
{
    public function redeem(Request $request): JsonResponse
    {
        abort_unless(PhpMyAdmin::enabled(), 404);
        abort_unless(hash_equals(PhpMyAdmin::config()['secret'], (string) $request->input('secret')), 403);
        $id = Cache::pull('smokepane-pma:' . hash('sha256', (string) $request->input('token')));
        abort_if($id === null, 404);
        $database = Database::query()->with('host')->findOrFail($id);

        return (new JsonResponse([
            'host' => $database->host->host,
            'port' => (int) $database->host->port,
            'database' => $database->database,
            'user' => $database->username,
            'password' => app(Encrypter::class)->decrypt($database->password),
        ]))->header('Cache-Control', 'no-store');
    }
}
