<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Smokepane\WipeLock;

/** Refuses changes to a server while it is being wiped. */
class SmokepaneWipeLock
{
    public function handle(Request $request, Closure $next): mixed
    {
        $server = $request->route('server');
        // The upload address is fetched with GET but lets files be written.
        $reading = $request->isMethodSafe() && !str_ends_with($request->path(), '/files/upload');
        // The wipe's own schedule stays editable, so a stuck run can be deleted.
        if (!$reading && $server instanceof Server && !str_contains($request->path(), '/wipes') && WipeLock::locked($server)) {
            abort(409, 'This server is being wiped. Wait for the wipe to finish.');
        }

        return $next($request);
    }
}
