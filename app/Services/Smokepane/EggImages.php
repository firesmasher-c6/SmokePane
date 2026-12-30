<?php

namespace Pterodactyl\Services\Smokepane;

/** The egg repositories ship no artwork, so pick public images by the egg's folder. */
class EggImages
{
    /** Folder fragment => Steam store app id (the game, not its dedicated server). First match wins. */
    private const STEAM = [
        '7_days_to_die' => 251570, 'abiotic_factor' => 427410, 'among_us' => 945360, 'ark_survival_ascended' => 2399830,
        'ark_survival_evolved' => 346110, 'arma_reforger' => 1874880, 'arma3' => 107410, 'assetto_corsa' => 244210,
        'astroneer' => 361420, 'automobilista2' => 1066890, 'avorion' => 445220, 'barotrauma' => 602960, 'beamng' => 284160,
        'black_mesa' => 362890, 'conan_exiles' => 440900, 'core_keeper' => 1621690, 'counter_strike_1.6' => 10,
        'counter_strike_2' => 730, 'counter_strike_source' => 240, 'craftopia' => 1307550, 'cryofall' => 829590,
        'day_of_defeat' => 300, 'dayz' => 221100, 'ddnet' => 412220, 'dont_starve' => 322330, 'eco' => 382310,
        'empyrion' => 383120, 'enshrouded' => 1203620, 'factorio' => 427520, 'gmod' => 4000, 'fivem' => 271590,
        'half_life_2_deathmatch' => 320, 'hlds_server' => 70, 'holdfast' => 589290, 'hurtworld' => 393420,
        'icarus' => 1149460, 'insurgency_sandstorm' => 581320, 'killing_floor_2' => 232090, 'ksp' => 220200,
        'left4dead_2' => 550, 'left4dead' => 500, 'mindustry' => 1127400, 'mordhau' => 629760, 'bannerlord' => 261550,
        'necesse' => 1169040, 'nmrih' => 224260, 'openttd' => 1536610, 'palworld' => 1623730, 'pavlov_vr' => 555160,
        'post_scriptum' => 736220, 'project_zomboid' => 108600, 'quake_live' => 282440, 'rimworld' => 294100,
        'risk_of_rain_2' => 632360, 'rust' => 252490, 'satisfactory' => 526870, 'scpsl' => 700330,
        'sonsoftheforest' => 1326470, 'space_engineers' => 244850, 'squad' => 393380, 'starbound' => 211820,
        'stationeers' => 544550, 'stormworks' => 573090, 'subnautica' => 264710, 'svencoop' => 225840,
        'team_fortress_2' => 440, 'tmodloader' => 1281930, 'terraria' => 105600, 'the_forest' => 242760,
        'the_isle' => 376210, 'american-truck' => 270880, 'euro-truck' => 227300, 'unturned' => 304930,
        'v_rising' => 1604030, 'valheim' => 892970,
    ];

    /** Folder fragment => icon name in the selfh.st and dashboard-icons sets. */
    private const ICONS = [
        'minecraft' => 'minecraft', 'code-server' => 'code-server', 'forgejo' => 'forgejo', 'gitea' => 'gitea',
        'grafana' => 'grafana', 'prometheus' => 'prometheus', 'loki' => 'loki', 'mariadb' => 'mariadb',
        'postgres' => 'postgresql', 'mongodb' => 'mongodb', 'redis' => 'redis', 'meilisearch' => 'meilisearch',
        'elasticsearch' => 'elasticsearch', 'minio' => 'minio', 'rabbitmq' => 'rabbitmq', 'nats' => 'nats',
        'uptime-kuma' => 'uptime-kuma', 'teamspeak' => 'teamspeak', 'ts3' => 'teamspeak', 'owncast' => 'owncast',
        'foundry_vtt' => 'foundry-virtual-tabletop', 'foldingathome' => 'foldingathome', 'discord' => 'discord',
        'twitch' => 'twitch', 'nodejs' => 'nodejs', 'nodemon' => 'nodejs', 'python' => 'python', 'golang' => 'go',
        'java' => 'java', 'bun' => 'bun', 'deno' => 'deno', 'dotnet' => 'dotnet', 'elixir' => 'elixir', 'dart' => 'dart',
        'lua' => 'lua', 'generic-eggs/rust' => 'rust',
    ];

    /** Candidate URLs, best first; the page tries the next one when an image is missing. */
    public static function for(string $source): array
    {
        $path = strtolower(dirname($source));
        $urls = [];
        if (str_starts_with($source, 'pterodactyl/game-eggs/') && !str_contains($path, '/minecraft')) {
            foreach (self::STEAM as $key => $id) {
                if (str_contains($path, $key)) {
                    $urls[] = "https://cdn.cloudflare.steamstatic.com/steam/apps/$id/header.jpg";
                    $urls[] = "https://shared.akamai.steamstatic.com/store_item_assets/steam/apps/$id/header.jpg";
                    $urls[] = "https://cdn.cloudflare.steamstatic.com/steam/apps/$id/capsule_616x353.jpg";
                    break;
                }
            }
        }
        $icon = null;
        foreach (self::ICONS as $key => $name) {
            if (str_contains($path, $key)) {
                $icon = $name;
                break;
            }
        }
        // Unmapped eggs still get a try under their own folder name.
        $icon ??= str_replace('_', '-', basename($path));
        $urls[] = 'https://cdn.jsdelivr.net/gh/selfhst/icons/svg/' . rawurlencode($icon) . '.svg';
        $urls[] = 'https://cdn.jsdelivr.net/gh/homarr-labs/dashboard-icons/png/' . rawurlencode($icon) . '.png';

        // The parent folder often names the software, and the last entry always exists.
        $parent = str_replace('_', '-', basename(dirname($path)));
        if ($parent !== '' && $parent !== '.') {
            $urls[] = 'https://cdn.jsdelivr.net/gh/selfhst/icons/svg/' . rawurlencode($parent) . '.svg';
        }
        $last = str_starts_with($source, 'pterodactyl/game-eggs/') ? 'steam' : 'docker';
        $urls[] = "https://cdn.jsdelivr.net/gh/selfhst/icons/svg/$last.svg";

        return $urls;
    }
}
