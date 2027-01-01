<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Exceptions\DisplayException;

/** Cloudflare DNS records pointing a name at a server. The API token stays in storage/. */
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

        return array_merge(['enabled' => false, 'token' => '', 'limit' => 1, 'domains' => []], is_array($saved) ? $saved : []);
    }

    public static function active(): bool
    {
        $c = self::config();

        return $c['enabled'] && $c['token'] && $c['domains'];
    }

    /** Looks up each domain's zone, so a wrong token or domain is reported on save. */
    public static function save(array $input): bool
    {
        $old = self::config();
        $new = trim((string) ($input['token'] ?? ''));
        $token = $new !== '' ? Crypt::encryptString($new) : $old['token'];
        $domains = [];
        foreach (preg_split('/[\s,]+/', strtolower((string) ($input['domains'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $domain) {
            $zone = $token ? (self::api($token, 'get', 'zones', ['name' => $domain])[0]['id'] ?? null) : null;
            if (!$zone) {
                throw new DisplayException("Cloudflare has no zone named $domain for this token.");
            }
            $domains[$domain] = $zone;
        }
        \Pterodactyl\Services\Smokepane\JsonFile::write(self::file(), json_encode([
            'enabled' => !empty($input['enabled']),
            'token' => $token,
            'limit' => max(0, min(100, (int) ($input['limit'] ?? 1))),
            'domains' => $domains,
        ]), 0600);
        File::chmod(self::file(), 0600);

        return self::active();
    }

    private static function api(string $token, string $method, string $path, array $data = []): array
    {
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
        return DB::table(self::TABLE)->where('server_id', $server->id)->orderBy('id')->get(['id', 'name', 'domain', 'port'])->all();
    }

    public static function create(Server $server, string $name, string $domain): void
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
            foreach ([$host, $srv] as $check) {
                if (self::api($config['token'], 'get', "zones/$zone/dns_records", ['name' => $check])) {
                    throw new DisplayException('That subdomain is taken.');
                }
            }
            $allocation = $server->allocation;
            $records = self::records($server, $name, $domain);
            $made = [];
            try {
                foreach ($records as $record) {
                    $made[] = self::api($config['token'], 'post', "zones/$zone/dns_records", $record)['id'];
                }
                DB::table(self::TABLE)->insert([
                    'server_id' => $server->id, 'name' => $name, 'domain' => $domain, 'zone' => $zone,
                    'records' => json_encode($made), 'port' => $allocation->port,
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

    private static function records(Server $server, string $name, string $domain): array
    {
        $allocation = $server->allocation;
        $public = FILTER_FLAG_IPV4 | FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE;
        $ip = null;
        foreach ([$allocation->ip_alias, $allocation->ip] as $candidate) {
            if ($candidate && filter_var($candidate, FILTER_VALIDATE_IP, $public)) {
                $ip = $candidate;
                break;
            }
        }
        $host = "$name.$domain";

        return [
            ['type' => $ip ? 'A' : 'CNAME', 'name' => $host, 'content' => $ip ?: $server->node->fqdn, 'proxied' => false, 'ttl' => 1],
            ['type' => 'SRV', 'name' => "_minecraft._tcp.$host", 'ttl' => 1, 'data' => [
                'priority' => 0, 'weight' => 5, 'port' => $allocation->port, 'target' => $ip ? $host : $server->node->fqdn,
            ]],
        ];
    }

    /** Repoints records after a server's address or port changed. */
    public static function resync(): void
    {
        $token = self::config()['token'];
        if (!$token) {
            return;
        }
        foreach (DB::table(self::TABLE)->get() as $row) {
            $server = Server::query()->find($row->server_id);
            if (!$server || !$server->allocation) {
                continue;
            }
            rescue(function () use ($token, $row, $server) {
                // Covers port, IP and node changes. An empty cache only causes one repeat update.
                $records = self::records($server, $row->name, $row->domain);
                $key = "smokepane-subdomain-records:$row->id";
                $hash = sha1(json_encode($records));
                if (Cache::get($key) === $hash) {
                    return;
                }
                $ids = json_decode($row->records, true);
                foreach ($records as $i => $record) {
                    self::api($token, 'put', "zones/{$row->zone}/dns_records/{$ids[$i]}", $record);
                }
                DB::table(self::TABLE)->where('id', $row->id)->update(['port' => $server->allocation->port]);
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
