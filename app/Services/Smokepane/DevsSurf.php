<?php

namespace Pterodactyl\Services\Smokepane;

use GuzzleHttp\Client;
use GuzzleHttp\Psr7\Uri;
use GuzzleHttp\Psr7\Utils;
use GuzzleHttp\Psr7\UriResolver;
use Pterodactyl\Exceptions\DisplayException;

/** devs.surf DNS records, through its remote MCP server (SSE transport). */
class DevsSurf
{
    private const URL = 'https://devs.surf/mcp/sse';

    public static function handles(string $domain): bool
    {
        return str_ends_with($domain, '.devs.surf');
    }

    /** Runs one tool and returns its text output. */
    public static function call(string $token, string $tool, array $args): string
    {
        $http = new Client(['headers' => ['Authorization' => "Bearer $token"], 'timeout' => 20, 'allow_redirects' => false]);
        try {
            $stream = $http->get(self::URL, ['stream' => true, 'read_timeout' => 20, 'headers' => [
                'Authorization' => "Bearer $token", 'Accept' => 'text/event-stream',
            ]])->getBody();
            $deadline = time() + 40;
            $post = UriResolver::resolve(new Uri(self::URL), new Uri(self::event($stream, 'endpoint', $deadline)));
            if ($post->getHost() !== 'devs.surf' || $post->getScheme() !== 'https') {
                throw new DisplayException('devs.surf sent an unexpected address.');
            }
            $send = fn (array $message) => $http->post($post, ['json' => ['jsonrpc' => '2.0'] + $message]);
            $send(['id' => 1, 'method' => 'initialize', 'params' => [
                'protocolVersion' => '2024-11-05', 'capabilities' => (object) [],
                'clientInfo' => ['name' => 'smokepane', 'version' => '1.0'],
            ]]);
            self::reply($stream, 1, $deadline);
            $send(['method' => 'notifications/initialized']);
            $send(['id' => 2, 'method' => 'tools/call', 'params' => ['name' => $tool, 'arguments' => (object) $args]]);
            $reply = self::reply($stream, 2, $deadline);
            $stream->close();
        } catch (DisplayException $e) {
            throw $e;
        } catch (\Throwable $e) {
            report($e);
            throw new DisplayException('Could not reach devs.surf. Check the token and try again.');
        }
        $text = implode("\n", array_column($reply['result']['content'] ?? [], 'text'));
        if (isset($reply['error']) || !empty($reply['result']['isError'])) {
            throw new DisplayException('devs.surf refused: ' . mb_substr($reply['error']['message'] ?? $text, 0, 200));
        }

        return $text;
    }

    private static function event($stream, string $wanted, int $deadline): string
    {
        $event = 'message';
        $data = '';
        while (time() < $deadline) {
            $line = Utils::readLine($stream);
            if ($line === '') {
                break;
            }
            $line = rtrim($line, "\r\n");
            if ($line === '') {
                if ($event === $wanted && $data !== '') {
                    return $data;
                }
                $event = 'message';
                $data = '';
            } elseif (str_starts_with($line, 'event:')) {
                $event = trim(substr($line, 6));
            } elseif (str_starts_with($line, 'data:')) {
                $data .= ltrim(substr($line, 5));
            }
        }
        throw new DisplayException('devs.surf did not answer in time.');
    }

    private static function reply($stream, int $id, int $deadline): array
    {
        do {
            $message = json_decode(self::event($stream, 'message', $deadline), true);
        } while (($message['id'] ?? null) !== $id);

        return $message;
    }

    public static function records(string $token, string $domain): array
    {
        $text = self::call($token, 'list_dns_records', ['domain' => $domain]);
        $json = json_decode(preg_replace('/^[^\[{]*|[^\]}]*$/', '', $text), true);
        if (!is_array($json)) {
            throw new DisplayException('Unexpected reply from devs.surf: ' . mb_substr($text, 0, 200));
        }
        $found = [];
        $walk = function (array $node) use (&$walk, &$found) {
            if (isset($node['type']) && (isset($node['id']) || isset($node['record_id']))) {
                $found[] = $node + ['id' => $node['record_id'] ?? null];

                return;
            }
            foreach (array_filter($node, 'is_array') as $child) {
                $walk($child);
            }
        };
        $walk($json);

        return $found;
    }

    private static function find(string $token, string $domain, string $host): array
    {
        $names = [$host, "$host.", substr($host, 0, -strlen(".$domain"))];

        return array_values(array_filter(
            self::records($token, $domain),
            fn ($r) => in_array(strtolower($r['name'] ?? $r['host'] ?? ''), $names, true)
        ));
    }

    /** Answers the same calls the Subdomains service makes to Cloudflare. */
    public static function handle(string $token, string $domain, string $method, ?string $id, array $data): array
    {
        if ($method === 'get') {
            return self::find($token, $domain, $data['name']);
        }
        if ($method === 'delete' || $method === 'put') {
            $exists = array_filter(self::records($token, $domain), fn ($r) => (string) $r['id'] === $id);
            if ($exists) {
                self::call($token, 'delete_dns_record', ['domain' => $domain, 'record_id' => $id]);
            }
            if ($method === 'delete') {
                return [];
            }
        }
        self::call($token, 'add_dns_record', [
            'domain' => $domain, 'type' => $data['type'], 'content' => $data['content'], 'ttl' => 60,
            'name' => substr($data['name'], 0, -strlen(".$domain")),
        ]);
        $made = self::find($token, $domain, $data['name']);
        if (!$made) {
            throw new DisplayException('devs.surf accepted the record but does not list it.');
        }

        return ['id' => (string) end($made)['id']];
    }
}
