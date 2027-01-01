<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

/** Split, subdomain and proxy slots on Build Configuration and the application API. */
class SmokepaneSlots
{
    /** name => [table, column] */
    private const SLOTS = [
        'splits' => ['smokepane_split_limits', 'splits'],
        'subdomains' => ['smokepane_subdomain_limits', 'slots'],
        'proxies' => ['smokepane_proxy_limits', 'slots'],
    ];

    public static function values(Server $server): array
    {
        $out = [];
        foreach (self::SLOTS as $key => [$table, $column]) {
            $out[$key] = DB::table($table)->where('server_id', $server->id)->value($column);
        }

        return $out;
    }

    public function handle(Request $request, Closure $next): mixed
    {
        $api = $request->is('api/*');
        $input = [];
        foreach (array_keys(self::SLOTS) as $key) {
            $field = $api ? "feature_limits.$key" : "smokepane_$key";
            // The API leaves an omitted value alone; an emptied admin field goes back to the default.
            if ($request->has($field) && (!$api || $request->input($field) !== null)) {
                $input[$key] = $request->input($field);
            }
        }
        Validator::make($input, ['splits' => 'nullable|integer|between:0,100', 'subdomains' => 'nullable|integer|between:0,100', 'proxies' => 'nullable|integer|between:0,100'])->validate();

        $response = $next($request);
        if ($response->getStatusCode() >= 400 || ($response->exception ?? null)) {
            return $response;
        }

        $server = $request->route('server');
        $id = $server instanceof Server ? $server->id : ($server ?: (json_decode((string) $response->getContent(), true)['attributes']['id'] ?? null));
        if (!$id) {
            return $response;
        }
        foreach ($input as $key => $value) {
            [$table, $column] = self::SLOTS[$key];
            if ($value === null || $value === '') {
                DB::table($table)->where('server_id', $id)->delete();
            } else {
                DB::table($table)->updateOrInsert(['server_id' => $id], [$column => (int) $value]);
            }
        }

        return $response;
    }
}
