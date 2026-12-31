<?php

namespace Pterodactyl\Services\Smokepane;

use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Cache;

/** The newest published Smokepane release on GitHub. */
class UpdateCheck
{
    public const REPO = 'firesmasher-c6/SmokePane';

    /** The theme version from the latest release tag such as 1.3.0, or null when GitHub cannot say. */
    public static function latest(): ?string
    {
        $cached = Cache::get('smokepane-latest');
        if ($cached !== null) {
            return $cached ?: null;
        }
        $version = '';
        try {
            $response = Http::acceptJson()->withUserAgent('SmokePane')->timeout(4)
                ->get('https://api.github.com/repos/' . self::REPO . '/releases/latest');
            $tag = (string) ($response->successful() ? $response->json('tag_name') : '');
            if (preg_match('/^\d+(?:\.\d+)+$/', $tag)) {
                $version = $tag;
            }
        } catch (\Exception $exception) {
            report($exception);
        }
        // Failures are remembered briefly so the overview never waits on GitHub every load.
        Cache::put('smokepane-latest', $version, $version ? now()->addHours(6) : now()->addMinutes(30));

        return $version ?: null;
    }
}
