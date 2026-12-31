<?php

namespace Pterodactyl\Enum;

use Illuminate\Http\Request;
use Webmozart\Assert\Assert;
use Pterodactyl\Models\Server;
use Pterodactyl\Services\Servers\EnvironmentService;
use Pterodactyl\Services\Smokepane\EnvironmentVariables;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Routing\Middleware\ThrottleRequests;

/**
 * A basic resource throttler for individual servers. This is applied in addition
 * to existing rate limits and allows the code to slow down speedy users that might
 * be creating resources a little too quickly for comfort. This throttle generally
 * only applies to creation flows, and not general view/edit/delete flows.
 */
enum ResourceLimit
{
    case Allocation;
    case Backup;
    case Database;
    case Schedule;
    case Subuser;
    case Websocket;
    case FilePull;

    public function throttleKey(): string
    {
        return mb_strtolower("api.client:server-resource:{$this->name}");
    }

    /**
     * Returns a middleware that will throttle the specific resource by server. This
     * throttle applies to any user making changes to that resource on the specific
     * server, it is NOT per-user.
     */
    public function middleware(): string
    {
        return ThrottleRequests::using($this->throttleKey());
    }

    public function limit(): Limit
    {
        return match($this) {
            self::Backup => Limit::perMinutes(15, 3),
            self::Database => Limit::perMinute(2),
            // Raised from 5: the plugin, modpack and version installers pull through this.
            self::FilePull => Limit::perMinutes(10, 100),
            self::Subuser => Limit::perMinutes(15, 10),
            self::Websocket => Limit::perMinute(5),
            default => Limit::perMinute(2),
        };
    }

    public static function boot(): void
    {
        // Smokepane: owners' environment variables. Registered here because the theme already ships this file.
        app()->bind(EnvironmentService::class, EnvironmentVariables::class);
        app()->bind(\Pterodactyl\Services\Servers\GetUserPermissionsService::class, \Pterodactyl\Services\Smokepane\WipePermissions::class);
        // The server's schedules do not run while it is being wiped.
        \Illuminate\Support\Facades\Bus::pipeThrough([function ($job, $next) {
            if ($job instanceof \Pterodactyl\Jobs\Schedule\RunTaskJob && \Pterodactyl\Services\Smokepane\WipeLock::locked($job->task->server)) {
                $job->failed();

                return null;
            }

            return $next($job);
        }]);

        foreach (self::cases() as $case) {
            RateLimiter::for($case->throttleKey(), function (Request $request) use ($case) {
                Assert::isInstanceOf($server = $request->route()->parameter('server'), Server::class);

                return $case->limit()->by($server->uuid);
            });
        }
    }
}
