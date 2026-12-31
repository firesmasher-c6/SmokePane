<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;

/** Stops remote downloads aimed at the node itself or its private network. */
class SmokepaneSafePull
{
    public function handle(Request $request, Closure $next): mixed
    {
        $problem = self::problem((string) $request->input('url'));
        abort_if($problem !== null, 422, (string) $problem);

        return $next($request);
    }

    public static function problem(string $url): ?string
    {
        $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');
        if (!in_array(strtolower((string) parse_url($url, PHP_URL_SCHEME)), ['http', 'https']) || $host === '') {
            return 'Enter an http or https link.';
        }
        $ips = filter_var($host, FILTER_VALIDATE_IP)
            ? [$host]
            : array_merge(gethostbynamel($host) ?: [], array_column(@dns_get_record($host, DNS_AAAA) ?: [], 'ipv6'));
        if (!$ips) {
            return 'That host could not be found.';
        }
        foreach ($ips as $ip) {
            $public = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE);
            // 100.64.0.0/10, shared address space, which the filter lets through.
            $shared = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (ip2long($ip) & 0xFFC00000) === ip2long('100.64.0.0');
            if (!$public || $shared) {
                return 'Links to private addresses are not allowed.';
            }
        }

        return null;
    }
}
