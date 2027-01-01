<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\Http;
use Pterodactyl\Exceptions\DisplayException;

/** dynv6.com DNS records, through its REST API (v2). */
class Dynv6
{
    private const URL = 'https://dynv6.com/api/v2';

    private const SUFFIXES = ['.dynv6.net', '.v6.army', '.v6.navy', '.v6.rocks', '.dns.army', '.dns.navy'];

    public static function handles(string $domain): bool
    {
        foreach (self::SUFFIXES as $suffix) {
            if (str_ends_with($domain, $suffix)) {
                return true;
            }
        }

        return false;
    }

    private static function send(string $token, string $method, string $path, array $data = []): array
    {
        try {
            $response = Http::withToken($token)->acceptJson()->timeout(15)
                ->withOptions(['allow_redirects' => false])->$method(self::URL . "/$path", $data);
        } catch (\Throwable $e) {
            report($e);
            throw new DisplayException('Could not reach dynv6. Try again.');
        }
        // A record removed by hand is already gone.
        if ($method === 'delete' && $response->status() === 404) {
            return [];
        }
        if (!$response->successful()) {
            throw new DisplayException('dynv6 refused: HTTP ' . $response->status() . '. Check the token and zone.');
        }

        return (array) $response->json();
    }

    public static function zone(string $token, string $domain): string
    {
        $id = self::send($token, 'get', 'zones/by-name/' . rawurlencode($domain))['id'] ?? null;
        if (!$id) {
            throw new DisplayException("dynv6 has no zone named $domain for this token.");
        }

        return (string) $id;
    }

    /** Answers the same calls the Subdomains service makes to Cloudflare. */
    public static function handle(string $token, string $zone, string $method, ?string $id, array $data): array
    {
        if ($method === 'delete') {
            return self::send($token, 'delete', "zones/$zone/records/$id");
        }
        $domain = strtolower(self::send($token, 'get', "zones/$zone")['name'] ?? '');
        $full = strtolower($data['name']);
        // dynv6 record names are relative to the zone.
        $name = str_ends_with($full, ".$domain") ? substr($full, 0, -strlen(".$domain")) : $full;
        if ($method === 'get') {
            return array_values(array_filter(
                self::send($token, 'get', "zones/$zone/records"),
                fn ($r) => strtolower($r['name'] ?? '') === $name
            ));
        }
        $value = $data['content'] ?? $data['data']['target'];
        // dynv6 appends the zone to a hostname target, unless it ends in a dot.
        if (in_array($data['type'], ['CNAME', 'SRV'], true)) {
            $value = str_ends_with(strtolower($value), ".$domain")
                ? substr($value, 0, -strlen(".$domain"))
                : rtrim($value, '.') . '.';
        }
        $record = ['name' => $name, 'type' => $data['type'], 'data' => $value];
        if ($data['type'] === 'SRV') {
            $record += array_intersect_key($data['data'], array_flip(['priority', 'weight', 'port']));
        }
        // Replaced, not patched: the type can change between A and CNAME.
        if ($method === 'put') {
            self::send($token, 'delete', "zones/$zone/records/$id");
        }
        $made = self::send($token, 'post', "zones/$zone/records", $record);
        if (empty($made['id'])) {
            throw new DisplayException('dynv6 did not return the new record.');
        }

        return ['id' => (string) $made['id']];
    }
}
