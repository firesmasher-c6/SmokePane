<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Exceptions\DisplayException;

/** Cloudflare, devs.surf or dynv6 DNS records pointing a name at a server. The API token stays in storage/. */
class Subdomains
{
    private const TABLE = 'smokepane_subdomains';

    private const RESERVED = ['www', 'mail', 'smtp', 'imap', 'pop', 'ftp', 'ns1', 'ns2', 'panel', 'admin', 'api', 'node', 'root', 'autodiscover'];

    private static function file(): string
    {
        return storage_path('app/smokepane-subdomains.json');
    }

    public static function config(): array
    {
        $saved = \Pterodactyl\Services\Smokepane\JsonFile::read(self::file());

        return array_merge(['enabled' => false, 'token' => '', 'devs_token' => '', 'dynv6_token' => '', 'custom' => false, 'limit' => 1, 'domains' => []], is_array($saved) ? $saved : []);
    }

    public static function active(): bool
    {
        $c = self::config();

        return $c['enabled'] && ($c['token'] || $c['devs_token'] || $c['dynv6_token']) && $c['domains'];
    }

    /** Looks up each domain's zone, so a wrong token or domain is reported on save. */
    public static function save(array $input): bool
    {
        $old = self::config();
        $new = trim((string) ($input['token'] ?? ''));
        $token = $new !== '' ? Crypt::encryptString($new) : $old['token'];
        $devs = trim((string) ($input['devs_token'] ?? ''));
        $devsToken = $devs !== '' ? Crypt::encryptString($devs) : $old['devs_token'];
        $dyn = trim((string) ($input['dynv6_token'] ?? ''));
        $dynToken = $dyn !== '' ? Crypt::encryptString($dyn) : $old['dynv6_token'];
        $domains = [];
        foreach (preg_split('/[\s,]+/', strtolower((string) ($input['domains'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $domain) {
            if (DevsSurf::handles($domain)) {
                if (!$devsToken) {
                    throw new DisplayException("Add a devs.surf API token to use $domain.");
                }
                // Fails unless the token owns the domain.
                DevsSurf::records(Crypt::decryptString($devsToken), $domain);
                $domains[$domain] = "devs:$domain";
                continue;
            }
            if (Dynv6::handles($domain) && !$dynToken) {
                throw new DisplayException("Add a dynv6 HTTP token to use $domain.");
            }
            $zone = !Dynv6::handles($domain) && $token ? (self::api($token, 'get', 'zones', ['name' => $domain])[0]['id'] ?? null) : null;
            // Your own domain can also be hosted on dynv6.
            if (!$zone && $dynToken) {
                $zone = 'dynv6:' . Dynv6::zone(Crypt::decryptString($dynToken), $domain);
            }
            if (!$zone) {
                throw new DisplayException("Cloudflare has no zone named $domain for this token.");
            }
            $domains[$domain] = $zone;
        }
        \Pterodactyl\Services\Smokepane\JsonFile::write(self::file(), json_encode([
            'enabled' => !empty($input['enabled']),
            'token' => $token,
            'devs_token' => $devsToken,
            'dynv6_token' => $dynToken,
            'custom' => !empty($input['custom']),
            'limit' => max(0, min(100, (int) ($input['limit'] ?? 1))),
            'domains' => $domains,
        ]), 0600);
        File::chmod(self::file(), 0600);

        return self::active();
    }

    private static function api(string $token, string $method, string $path, array $data = []): array
    {
        if (preg_match('#^zones/devs:([^/]+)/dns_records(?:/(.+))?$#', $path, $m)) {
            $devs = self::config()['devs_token'];
            if (!$devs) {
                throw new DisplayException('No devs.surf token is saved.');
            }

            return DevsSurf::handle(Crypt::decryptString($devs), $m[1], $method, $m[2] ?? null, $data);
        }
        if (preg_match('#^zones/dynv6:([^/]+)/dns_records(?:/(.+))?$#', $path, $m)) {
            $dyn = self::config()['dynv6_token'];
            if (!$dyn) {
                throw new DisplayException('No dynv6 token is saved.');
            }

            return Dynv6::handle(Crypt::decryptString($dyn), $m[1], $method, $m[2] ?? null, $data);
        }
        try {
            $response = Http::withToken(Crypt::decryptString($token))->acceptJson()->timeout(15)
                ->$method("https://api.cloudflare.com/client/v4/$path", $data);
        } catch (\Throwable $e) {
            report($e);
            throw new DisplayException('Could not reach Cloudflare. Try again.');
        }
        if (!$response->successful()) {
            throw new DisplayException('Cloudflare refused: ' . ($response->json('errors.0.message') ?: 'HTTP ' . $response->status()));
        }

        return (array) $response->json('result');
    }

    public static function limit(Server $server): int
    {
        $own = DB::table('smokepane_subdomain_limits')->where('server_id', $server->id)->value('slots');

        return (int) ($own ?? self::config()['limit']);
    }

    public static function forServer(Server $server): array
    {
        return DB::table(self::TABLE)->where('server_id', $server->id)->orderBy('id')->get()->map(function ($row) use ($server) {
            $allocation = self::allocation($server, $row->allocation_id ?? null);
            $target = $row->target ?? null;

            return [
                'id' => $row->id,
                'name' => $row->name,
                'domain' => $row->domain,
                'address' => self::address($server, $row),
                'destination' => ($target ?: ($allocation->ip_alias ?: $allocation->ip)) . ":$row->port",
                // The hourly resync has not caught up with a port change yet.
                'stale' => !$target && (int) $row->port !== (int) $allocation->port,
            ];
        })->all();
    }

    /** What players type. Only Java Minecraft reads the SRV record that hides the port. */
    private static function address(Server $server, object $row): string
    {
        $host = "$row->name.$row->domain";
        $kind = strtolower(($server->nest->name ?? '') . ' ' . ($server->egg->name ?? ''));
        $srv = !DevsSurf::handles($row->domain) && str_contains($kind, 'minecraft') && !str_contains($kind, 'bedrock');

        return $srv || (int) $row->port === 25565 ? $host : "$host:$row->port";
    }

    /** Server uuid => subdomain address. Names pointing elsewhere are left out. */
    public static function addresses(array $serverIds): array
    {
        if (!self::config()['enabled']) {
            return [];
        }
        $rows = DB::table(self::TABLE)->whereIn('server_id', $serverIds)->whereNull('target')->orderBy('id')->get()->groupBy('server_id');
        $out = [];
        foreach (Server::query()->with(['nest', 'egg', 'allocation'])->whereIn('id', $rows->keys()->all())->get() as $server) {
            $mine = $rows[$server->id];
            $row = $mine->first(fn ($r) => (int) $r->port === (int) ($server->allocation->port ?? 0)) ?? $mine->first();
            $out[$server->uuid] = self::address($server, $row);
        }

        return $out;
    }

    /** The chosen allocation while the server still has it, otherwise the primary one. */
    private static function allocation(Server $server, ?int $id)
    {
        return ($id ? $server->allocations()->find($id) : null) ?? $server->allocation;
    }

    public static function create(Server $server, string $name, string $domain, ?int $allocationId = null, ?string $target = null, ?int $port = null): void
    {
        $config = self::config();
        $zone = $config['domains'][$domain] ?? null;
        if (!$zone || in_array($name, self::RESERVED, true)) {
            throw new DisplayException('That name or domain is not available.');
        }
        $lock = Cache::lock("smokepane-subdomain-$domain", 60);
        $quota = Cache::lock("smokepane-subdomain-server-$server->id", 60);
        if (!$quota->get()) {
            throw new DisplayException('Another subdomain is being created. Try again shortly.');
        }
        if (!$lock->get()) {
            $quota->release();
            throw new DisplayException('Another subdomain is being created. Try again shortly.');
        }
        try {
            if (DB::table(self::TABLE)->where('server_id', $server->id)->count() >= self::limit($server)) {
                throw new DisplayException('This server has no subdomains left.');
            }
            $host = "$name.$domain";
            $srv = "_minecraft._tcp.$host";
            // Never touch a name that already has records, whoever made them.
            foreach (DevsSurf::handles($domain) ? [$host] : [$host, $srv] as $check) {
                if (self::api($config['token'], 'get', "zones/$zone/dns_records", ['name' => $check])) {
                    throw new DisplayException('That subdomain is taken.');
                }
            }
            $allocation = $allocationId ? $server->allocations()->find($allocationId) : $server->allocation;
            if (!$allocation) {
                throw new DisplayException('That allocation does not belong to this server.');
            }
            $port = $target ? $port : $allocation->port;
            if ($target === $host) {
                throw new DisplayException('A subdomain cannot point to itself.');
            }
            $records = self::records($server, $name, $domain, $allocationId, $target, $port);
            $made = [];
            try {
                foreach ($records as $record) {
                    $made[] = self::api($config['token'], 'post', "zones/$zone/dns_records", $record)['id'];
                }
                DB::table(self::TABLE)->insert([
                    'server_id' => $server->id, 'name' => $name, 'domain' => $domain, 'zone' => $zone,
                    'records' => json_encode($made), 'port' => $port,
                    'allocation_id' => $target ? null : $allocationId, 'target' => $target,
                ]);
            } catch (\Throwable $e) {
                foreach ($made as $id) {
                    rescue(fn () => self::api($config['token'], 'delete', "zones/$zone/dns_records/$id"));
                }
                throw $e;
            }
        } finally {
            $lock->release();
            $quota->release();
        }
    }

    private static function records(Server $server, string $name, string $domain, ?int $allocationId = null, ?string $target = null, ?int $port = null): array
    {
        $allocation = self::allocation($server, $allocationId);
        $port = $target ? $port : $allocation->port;
        $public = FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        $ip = null;
        foreach ($target ? [$target] : [$allocation->ip_alias, $allocation->ip] as $candidate) {
            if ($candidate && filter_var($candidate, FILTER_VALIDATE_IP, $public)) {
                $ip = $candidate;
                break;
            }
        }
        $host = "$name.$domain";
        $fallback = $target && !$ip ? $target : $server->node->fqdn;

        if (DevsSurf::handles($domain)) {
            // devs.surf has no SRV records, so players add the port.
            return [['type' => $ip ? 'A' : 'CNAME', 'name' => $host, 'content' => $ip ?: $fallback]];
        }

        return [
            ['type' => $ip ? 'A' : 'CNAME', 'name' => $host, 'content' => $ip ?: $fallback, 'proxied' => false, 'ttl' => 1],
            ['type' => 'SRV', 'name' => "_minecraft._tcp.$host", 'ttl' => 1, 'data' => [
                'priority' => 0, 'weight' => 5, 'port' => $port, 'target' => $ip ? $host : $fallback,
            ]],
        ];
    }

    /** Repoints records after a server's address or port changed. */
    public static function resync(): void
    {
        $token = self::config()['token'];
        if (!$token && !self::config()['devs_token'] && !self::config()['dynv6_token']) {
            return;
        }
        foreach (DB::table(self::TABLE)->get() as $row) {
            $server = Server::query()->find($row->server_id);
            if (!$server || !$server->allocation) {
                continue;
            }
            rescue(function () use ($token, $row, $server) {
                // Covers port, IP and node changes. An empty cache only causes one repeat update.
                $records = self::records($server, $row->name, $row->domain, $row->allocation_id, $row->target, $row->port);
                $key = "smokepane-subdomain-records:$row->id";
                $hash = sha1(json_encode($records));
                if (Cache::get($key) === $hash) {
                    return;
                }
                $ids = json_decode($row->records, true);
                foreach ($records as $i => $record) {
                    $ids[$i] = self::api($token, 'put', "zones/{$row->zone}/dns_records/{$ids[$i]}", $record)['id'] ?? $ids[$i];
                    DB::table(self::TABLE)->where('id', $row->id)->update(['records' => json_encode($ids)]);
                }
                DB::table(self::TABLE)->where('id', $row->id)->update(['port' => $row->target ? $row->port : self::allocation($server, $row->allocation_id)->port]);
                Cache::forever($key, $hash);
            });
        }
    }

    public static function delete(Server $server, int $id): void
    {
        $row = DB::table(self::TABLE)->where('server_id', $server->id)->where('id', $id)->first();
        if (!$row) {
            return;
        }
        $token = self::config()['token'];
        foreach (json_decode($row->records, true) as $record) {
            try {
                self::api($token, 'delete', "zones/{$row->zone}/dns_records/$record");
            } catch (DisplayException $e) {
                // Already removed by hand is fine.
                if (!str_contains(strtolower($e->getMessage()), 'does not exist')) {
                    throw $e;
                }
            }
        }
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    /** Retries records left behind when Cloudflare failed during a server deletion. */
    public static function sweep(): void
    {
        $rows = DB::table(self::TABLE)->whereNotIn('server_id', Server::query()->select('id'))->get();
        foreach ($rows as $row) {
            $server = (new Server())->forceFill(['id' => $row->server_id]);
            rescue(fn () => self::delete($server, $row->id));
        }
    }

    /** Called when a server is deleted. A Cloudflare failure must not block the deletion. */
    public static function purge(Server $server): void
    {
        foreach (self::forServer($server) as $row) {
            rescue(fn () => self::delete($server, $row->id));
        }
        rescue(fn () => DB::table('smokepane_subdomain_limits')->where('server_id', $server->id)->delete());
        rescue(fn () => DB::table('smokepane_split_limits')->where('server_id', $server->id)->delete());
    }
}
