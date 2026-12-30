<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Services\Servers\EnvironmentService;

/** Adds the owner's own variables to what the daemon puts in the server's environment. */
class EnvironmentVariables extends EnvironmentService
{
    public function handle(Server $server): array
    {
        // The panel's and egg's variables always win.
        $variables = parent::handle($server);
        foreach (self::query($server)->get(['name', 'value']) as $row) {
            if (!array_key_exists($row->name, $variables)) {
                try {
                    $variables[$row->name] = Crypt::decryptString($row->value);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return $variables;
    }

    public static function query(Server $server)
    {
        return DB::table('smokepane_env')->where('server_id', $server->id)->where('owner_id', $server->owner_id);
    }
}
