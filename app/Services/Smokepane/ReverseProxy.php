<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Exceptions\DisplayException;

/** nginx sites on each node, written by the agent in agent/. Tokens stay in storage/. */
class ReverseProxy
{
    private const TABLE = 'smokepane_proxies';

    private const RESERVED = ['www', 'mail', 'smtp', 'imap', 'pop', 'ftp', 'ns1', 'ns2', 'panel', 'admin', 'api', 'node', 'root', 'autodiscover'];

    private static function file(): string
    {
        return storage_path('app/smokepane-proxies.json');
    }

    public static function config(): array
    {
        $saved = JsonFile::read(self::file());

        return array_merge(['enabled' => false, 'limit' => 3, 'token' => '', 'dynv6_token' => '', 'zones' => [], 'proxied' => false, 'tunnels' => false, 'lifetime' => 0, 'nodes' => []], is_array($saved) ? $saved : []);
    }

    /** Empty token fields keep what is saved. */
    public static function save(array $input): bool
    {
        $old = self::config();
        $token = trim((string) ($input['token'] ?? ''));
        $token = $token !== '' ? Crypt::encryptString($token) : $old['token'];
        $cloudflare = $token ?: Subdomains::config()['token'];
        $dyn = trim((string) ($input['dynv6_token'] ?? ''));
        $dyn = $dyn !== '' ? Crypt::encryptString($dyn) : ($old['dynv6_token'] ?? '');
        $dynv6 = $dyn ?: (Subdomains::config()['dynv6_token'] ?? '');
        $zones = [];
        foreach (preg_split('/[\s,]+/', strtolower((string) ($input['domains'] ?? '')), -1, PREG_SPLIT_NO_EMPTY) as $domain) {
            if (Dynv6::handles($domain) && !$dynv6) {
                throw new DisplayException("Add a dynv6 HTTP token to use $domain.");
            }
            $zone = !Dynv6::handles($domain) && $cloudflare ? (self::cloudflare($cloudflare, 'get', 'zones', ['name' => $domain])[0]['id'] ?? null) : null;
            // Your own domain can also be hosted on dynv6.
            if (!$zone && $dynv6) {
                $zone = 'dynv6:' . Dynv6::zone(Crypt::decryptString($dynv6), $domain);
            }
            if (!$zone) {
                throw new DisplayException("Cloudflare has no zone named $domain for this token.");
            }
            $zones[$domain] = $zone;
        }

        $nodes = [];
        foreach ((array) ($input['nodes'] ?? []) as $id => $node) {
            $url = rtrim(trim((string) ($node['url'] ?? '')), '/');
            if ($url === '') {
                continue;
            }
            $host = trim((string) parse_url($url, PHP_URL_HOST), '[]');
            $local = $host === '::1' || (filter_var($host, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && str_starts_with($host, '127.'));
            if (!str_starts_with($url, 'https://') && !(str_starts_with($url, 'http://') && $local)) {
                throw new DisplayException('Agent URLs must use https, or http with a loopback address.');
            }
            $own = trim((string) ($node['token'] ?? ''));
            $nodes[(int) $id] = [
                'url' => $url,
                'token' => $own !== '' ? Crypt::encryptString($own) : ($old['nodes'][$id]['token'] ?? ''),
                'ip' => trim((string) ($node['ip'] ?? '')),
                'cert' => self::certificate((string) ($node['cert'] ?? '')),
            ];
        }

        File::replace(self::file(), json_encode([
            'enabled' => !empty($input['enabled']),
            'limit' => max(0, min(100, (int) ($input['limit'] ?? 3))),
            'token' => $token,
            'dynv6_token' => $dyn,
            'zones' => $zones,
            'proxied' => !empty($input['proxied']),
            'tunnels' => !empty($input['tunnels']),
            'lifetime' => max(0, min(168, (int) ($input['lifetime'] ?? 0))),
            'nodes' => $nodes,
        ]), 0600);

        return !empty($input['enabled']) && $nodes;
    }

    /** Pasted certificates often arrive with indented or joined lines, so the PEM is rebuilt. */
    private static function certificate(string $input): string
    {
        if (trim($input) === '') {
            return '';
        }
        if (preg_match('/-----BEGIN CERTIFICATE-----(.+?)-----END CERTIFICATE-----/s', $input, $found)) {
            $pem = "-----BEGIN CERTIFICATE-----\n" . chunk_split(preg_replace('~[^A-Za-z0-9+/=]~', '', $found[1]), 64, "\n") . "-----END CERTIFICATE-----\n";
            if (@openssl_x509_read($pem)) {
                return $pem;
            }
        }
        throw new DisplayException('That agent certificate is not valid. Copy all of it, including the BEGIN and END lines.');
    }

    private static function cloudflare(string $token, string $method, string $path, array $data = []): array
    {
        if ($token === '') {
            throw new DisplayException('No Cloudflare token is saved. Add one in Admin > Add-ons.');
        }
        $response = Http::withToken(Crypt::decryptString($token))->acceptJson()->timeout(15)
            ->$method("https://api.cloudflare.com/client/v4/$path", $data);
        if (!$response->successful()) {
            throw new DisplayException('Cloudflare refused: ' . ($response->json('errors.0.message') ?: 'HTTP ' . $response->status()));
        }

        return (array) $response->json('result');
    }

    /** Record calls for a zone, on Cloudflare or dynv6. */
    private static function dns(string $zone, string $method, ?string $id = null, array $data = []): array
    {
        if (str_starts_with($zone, 'dynv6:')) {
            $token = self::config()['dynv6_token'] ?: Subdomains::config()['dynv6_token'];
            if (!$token) {
                throw new DisplayException('No dynv6 token is saved. Add one in Admin > Add-ons.');
            }

            return Dynv6::handle(Crypt::decryptString($token), substr($zone, 6), $method, $id, $data);
        }
        $token = self::config()['token'] ?: Subdomains::config()['token'];

        return self::cloudflare($token, $method, "zones/$zone/dns_records" . ($id ? "/$id" : ''), $data);
    }

    private static function agent(int $node, string $method, string $path, array $data = [], int $timeout = 180): array
    {
        $agent = self::config()['nodes'][$node] ?? null;
        if (!$agent || !$agent['token']) {
            throw new DisplayException('Reverse proxies are not set up on this node.');
        }
        try {
            $request = Http::withToken(Crypt::decryptString($agent['token']))->acceptJson()->timeout($timeout);
            // A self-signed agent certificate is trusted only for its own node.
            if (!empty($agent['cert'])) {
                $pem = storage_path("app/smokepane-agent-$node.crt");
                File::replace($pem, $agent['cert'] . "\n", 0600);
                $request->withOptions(['verify' => $pem]);
            }
            $response = $request->$method("{$agent['url']}/$path", $data);
        } catch (\Throwable $e) {
            report($e);
            throw new DisplayException('Could not reach the proxy agent on this node.');
        }
        if (!$response->successful()) {
            throw new DisplayException((string) ($response->json('error') ?: 'The proxy agent returned HTTP ' . $response->status()));
        }

        return (array) $response->json();
    }

    private static function zoneFor(string $domain): ?array
    {
        foreach (self::config()['zones'] as $name => $id) {
            if ($domain === $name || str_ends_with($domain, ".$name")) {
                return [$name, $id];
            }
        }

        return null;
    }

    /** The TXT record that proves a person controls their own domain. Differs for every server. */
    public static function proof(Server $server, string $domain): string
    {
        return 'smokepane=' . substr(hash_hmac('sha256', "$server->uuid|$domain", config('app.key')), 0, 32);
    }

    public static function forServer(Server $server): array
    {
        return DB::table(self::TABLE)->where('server_id', $server->id)->orderBy('id')->get(['id', 'domain', 'target', 'ssl'])->all();
    }

    /** The server's own limit from Build Configuration or billing, else the default. */
    public static function limit(Server $server): int
    {
        $own = DB::table('smokepane_proxy_limits')->where('server_id', $server->id)->value('slots');

        return (int) ($own ?? self::config()['limit']);
    }

    public static function targets(Server $server): array
    {
        return $server->allocations->mapWithKeys(fn ($a) => [$a->id => ($a->ip_alias ?: $a->ip) . ":$a->port"])->all();
    }

    public static function available(Server $server): bool
    {
        $config = self::config();

        return $config['enabled'] && isset($config['nodes'][$server->node_id]);
    }

    public static function create(Server $server, string $domain, int $allocation, string $ssl, ?string $cert, ?string $key): void
    {
        $config = self::config();
        if (!self::available($server)) {
            throw new DisplayException('Reverse proxies are not available on this server.');
        }
        $target = $server->allocations->firstWhere('id', $allocation);
        if (!$target) {
            throw new DisplayException('Pick one of this server’s allocations.');
        }
        // The administrator picks the kind of proxy, not the user.
        if (($ssl === 'tunnel') !== (bool) $config['tunnels']) {
            throw new DisplayException('Reload the page and try again.');
        }
        if ($ssl === 'tunnel') {
            self::createTunnel($server, $target);

            return;
        }
        $panel = strtolower((string) parse_url(config('app.url'), PHP_URL_HOST));
        if ($domain === $panel || DB::table('nodes')->where('fqdn', $domain)->exists()) {
            throw new DisplayException('That domain is not available.');
        }
        // Settings saved before https was required may still hold a plain http address.
        if ($ssl === 'custom' && !preg_match('~^(https://|http://(127\.|\[::1\]))~', $config['nodes'][$server->node_id]['url'])) {
            throw new DisplayException('Custom certificates need an https agent address on this node.');
        }
        $lock = Cache::lock('smokepane-proxy', 300);
        if (!$lock->get()) {
            throw new DisplayException('Another proxy is being created. Try again shortly.');
        }
        try {
            if (DB::table(self::TABLE)->where('server_id', $server->id)->count() >= self::limit($server)) {
                throw new DisplayException('This server has no proxies left.');
            }
            if (DB::table(self::TABLE)->where('domain', $domain)->exists()) {
                throw new DisplayException('That domain is taken.');
            }
            $zone = self::zoneFor($domain);
            $record = null;
            if ($zone) {
                // Names in the panel's own zones: one new label, never an existing record.
                $label = substr($domain, 0, -strlen($zone[0]) - 1);
                if ($label === '' || str_contains($label, '.') || in_array($label, self::RESERVED, true)
                    || self::dns($zone[1], 'get', null, ['name' => $domain])) {
                    throw new DisplayException('That domain is not available.');
                }
                $ip = $config['nodes'][$server->node_id]['ip'];
                if (!filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4)) {
                    throw new DisplayException('This node has no public IP set for DNS records.');
                }
                $record = self::dns($zone[1], 'post', null, [
                    'type' => 'A', 'name' => $domain, 'content' => $ip, 'proxied' => $config['proxied'], 'ttl' => 1,
                ])['id'];
            } else {
                $found = array_column(@dns_get_record("_smokepane.$domain", DNS_TXT) ?: [], 'txt');
                if (!in_array(self::proof($server, $domain), $found, true)) {
                    throw new DisplayException("Add a TXT record named _smokepane.$domain with the value " . self::proof($server, $domain) . ', then try again.');
                }
            }
            $host = in_array($target->ip, ['0.0.0.0', '::'], true) ? '127.0.0.1' : $target->ip;
            try {
                self::agent($server->node_id, 'put', "sites/$domain", [
                    'host' => $host, 'port' => $target->port, 'ssl' => $ssl, 'cert' => $cert, 'key' => $key,
                ]);
                DB::table(self::TABLE)->insert([
                    'server_id' => $server->id, 'node_id' => $server->node_id, 'domain' => $domain,
                    'target' => ($target->ip_alias ?: $target->ip) . ":$target->port", 'ssl' => $ssl,
                    'zone' => $record ? $zone[1] : null, 'record' => $record,
                ]);
            } catch (\Throwable $e) {
                // The agent may still be working; it queues this behind the create.
                rescue(fn () => self::agent($server->node_id, 'delete', "sites/$domain", [], 10));
                if ($record) {
                    rescue(fn () => self::dns($zone[1], 'delete', $record));
                }
                throw $e;
            }
        } finally {
            $lock->release();
        }
    }

    /** A temporary trycloudflare.com address. */
    private static function createTunnel(Server $server, $target): void
    {
        $config = self::config();
        $lock = Cache::lock('smokepane-proxy', 300);
        if (!$lock->get()) {
            throw new DisplayException('Another proxy is being created. Try again shortly.');
        }
        try {
            $mine = DB::table(self::TABLE)->where('server_id', $server->id);
            if ((clone $mine)->count() >= self::limit($server)) {
                throw new DisplayException('This server has no proxies left.');
            }
            $id = bin2hex(random_bytes(16));
            $host = in_array($target->ip, ['0.0.0.0', '::'], true) ? '127.0.0.1' : $target->ip;
            try {
                $url = self::agent($server->node_id, 'put', "tunnels/$id", ['host' => $host, 'port' => $target->port, 'ttl' => $config['lifetime'] * 3600])['url'] ?? '';
                DB::table(self::TABLE)->insert([
                    'server_id' => $server->id, 'node_id' => $server->node_id, 'domain' => (string) parse_url($url, PHP_URL_HOST),
                    'target' => ($target->ip_alias ?: $target->ip) . ":$target->port", 'ssl' => 'tunnel', 'record' => $id,
                ]);
            } catch (\Throwable $e) {
                rescue(fn () => self::agent($server->node_id, 'delete', "tunnels/$id", [], 10));
                throw $e;
            }
        } finally {
            $lock->release();
        }
    }

    /** A temporary link changes address when renewed. Returns each one's timing, by proxy id. */
    public static function refresh(Server $server): array
    {
        $status = [];
        foreach (DB::table(self::TABLE)->where('server_id', $server->id)->where('ssl', 'tunnel')->get() as $row) {
            rescue(function () use ($row, &$status) {
                $agent = self::agent((int) $row->node_id, 'get', "tunnels/$row->record", [], 5);
                if (!empty($agent['url'])) {
                    DB::table(self::TABLE)->where('id', $row->id)->update(['domain' => parse_url($agent['url'], PHP_URL_HOST)]);
                }
                $status[$row->id] = ['renewing' => empty($agent['url']), 'ttl' => (int) ($agent['ttl'] ?? 0), 'remaining' => (int) ($agent['remaining'] ?? 0), 'uptime' => (int) ($agent['uptime'] ?? 0)];
            }, null, false);
        }

        return $status;
    }

    /** Asks the agent for a new temporary address. */
    public static function renew(Server $server, int $id): void
    {
        $row = DB::table(self::TABLE)->where('server_id', $server->id)->where('id', $id)->where('ssl', 'tunnel')->first();
        if (!$row || !self::config()['tunnels']) {
            throw new DisplayException('That link cannot be renewed.');
        }
        if (!Cache::add("smokepane-renew-$row->id", 1, 60)) {
            throw new DisplayException('Wait a minute before asking for another link.');
        }
        self::agent((int) $row->node_id, 'post', "tunnels/$row->record", [], 10);
    }

    public static function delete(Server $server, int $id): void
    {
        $row = DB::table(self::TABLE)->where('server_id', $server->id)->where('id', $id)->first();
        if (!$row) {
            return;
        }
        $tunnel = $row->ssl === 'tunnel';
        // A deleted node has no agent left to ask.
        if (DB::table('nodes')->where('id', $row->node_id)->exists()) {
            self::agent((int) $row->node_id, 'delete', $tunnel ? "tunnels/$row->record" : "sites/$row->domain");
        }
        if ($row->record && !$tunnel) {
            try {
                self::dns($row->zone, 'delete', $row->record);
            } catch (DisplayException $e) {
                if (!str_contains(strtolower($e->getMessage()), 'does not exist')) {
                    throw $e;
                }
            }
        }
        DB::table(self::TABLE)->where('id', $id)->delete();
    }

    /** Removes proxies whose server no longer holds the port, after an allocation removal or a transfer. */
    public static function prune(): void
    {
        foreach (DB::table(self::TABLE)->get() as $row) {
            rescue(function () use ($row) {
                $server = Server::query()->find($row->server_id);
                $held = $server && (int) $server->node_id === (int) $row->node_id && $server->allocations->contains(
                    fn ($a) => in_array($row->target, ["$a->ip:$a->port", "$a->ip_alias:$a->port"], true)
                );
                if (!$held || ($row->ssl === 'tunnel' && $server->status === 'suspended')) {
                    self::delete($server ?? (new Server())->forceFill(['id' => $row->server_id]), $row->id);
                }
            });
        }
    }

    /** Called when a server is deleted. A failure here must not block the deletion. */
    public static function purge(Server $server): void
    {
        rescue(function () use ($server) {
            foreach (self::forServer($server) as $row) {
                rescue(fn () => self::delete($server, $row->id));
            }
            DB::table('smokepane_proxy_limits')->where('server_id', $server->id)->delete();
        });
    }
}
