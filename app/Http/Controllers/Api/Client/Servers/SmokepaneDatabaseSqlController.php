<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Database;
use Illuminate\Http\JsonResponse;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Services\Smokepane\DatabaseSql;
use Pterodactyl\Contracts\Extensions\HashidsInterface;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

class SmokepaneDatabaseSqlController extends ClientApiController
{
    private const MAX_KILOBYTES = 102400;

    public function export(Request $request, Server $server, string $databaseId): StreamedResponse
    {
        $database = $this->find($request, $server, $databaseId, 'database.read');
        $db = DatabaseSql::connect($database);
        set_time_limit(0);

        return response()->streamDownload(function () use ($db, $database) {
            DatabaseSql::export($db, $database->database, function (string $chunk) {
                echo $chunk;
                flush();
            });
            // Lets the browser tell a finished file from a cut off one.
            echo "\n-- Export complete\n";
        }, $database->database . '.sql', ['Content-Type' => 'application/sql', 'Cache-Control' => 'no-store']);
    }

    public function import(Request $request, Server $server, string $databaseId): JsonResponse
    {
        $database = $this->find($request, $server, $databaseId, 'database.update');
        $file = $request->file('file');
        if (!$file || !$file->isValid()) {
            throw new DisplayException('The upload failed. The file may be larger than the panel accepts.');
        }
        if (strtolower($file->getClientOriginalExtension()) !== 'sql') {
            throw new DisplayException('Choose a .sql file.');
        }
        if ($file->getSize() > self::MAX_KILOBYTES * 1024) {
            throw new DisplayException('The file can be at most 100 MB.');
        }
        set_time_limit(0);
        ignore_user_abort(true);

        return new JsonResponse(['statements' => DatabaseSql::import(DatabaseSql::connect($database), $file->getRealPath())]);
    }

    private function find(Request $request, Server $server, string $id, string $permission): Database
    {
        // Both reach the stored data, which needs the same trust as seeing the password.
        abort_unless($request->user()->can($permission, $server) && $request->user()->can('database.view_password', $server), 403);

        return Database::query()->with('host')->where('server_id', $server->id)
            ->findOrFail(app(HashidsInterface::class)->decodeFirst($id, 0));
    }
}
