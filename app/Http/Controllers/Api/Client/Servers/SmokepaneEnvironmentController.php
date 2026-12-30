<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Services\Smokepane\EnvironmentVariables;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

/** Owner only, on purpose: no administrator or subuser override. */
class SmokepaneEnvironmentController extends ClientApiController
{
    private const RESERVED = '/^(SERVER_|P_SERVER_|LD_)|^(STARTUP|PATH|HOME|USER|HOSTNAME|TZ)$/i';

    private function guard(Request $request, Server $server): void
    {
        abort_unless($request->user()->id === $server->owner_id, 403, 'Only the server owner can see or change these.');
    }

    public function index(Request $request, Server $server): JsonResponse
    {
        $this->guard($request, $server);

        // Names only. A value is sent when the owner asks to see that one.
        return new JsonResponse(['names' => EnvironmentVariables::query($server)->orderBy('name')->pluck('name')]);
    }

    public function show(Request $request, Server $server, string $name): JsonResponse
    {
        $this->guard($request, $server);
        $value = EnvironmentVariables::query($server)->where('name', $name)->value('value');
        abort_if($value === null, 404);

        return (new JsonResponse(['value' => Crypt::decryptString($value)]))->header('Cache-Control', 'no-store');
    }

    public function store(Request $request, Server $server)
    {
        $this->guard($request, $server);
        $name = (string) $request->input('name');
        $value = $request->input('value') ?? '';
        if (!preg_match('/^[A-Za-z_][A-Za-z0-9_]{0,63}$/', $name) || preg_match(self::RESERVED, $name)
            || $server->variables->contains('env_variable', $name)) {
            throw new DisplayException('That name is invalid or used by the panel.');
        }
        if (!is_string($value) || strlen($value) > 4096 || str_contains($value, "\0")) {
            throw new DisplayException('The value can be at most 4096 characters.');
        }
        $query = EnvironmentVariables::query($server);
        if (!(clone $query)->where('name', $name)->exists() && $query->count() >= 50) {
            throw new DisplayException('A server can have at most 50 variables.');
        }
        EnvironmentVariables::query($server)->updateOrInsert(
            ['server_id' => $server->id, 'owner_id' => $server->owner_id, 'name' => $name],
            ['value' => Crypt::encryptString($value)]
        );
        $this->sync($server);

        return response()->noContent();
    }

    public function delete(Request $request, Server $server, string $name)
    {
        $this->guard($request, $server);
        EnvironmentVariables::query($server)->where('name', $name)->delete();
        $this->sync($server);

        return response()->noContent();
    }

    private function sync(Server $server): void
    {
        try {
            app(DaemonServerRepository::class)->setServer($server)->sync();
        } catch (\Exception $e) {
            Log::warning($e); // The daemon reads them on the next start.
        }
    }
}
