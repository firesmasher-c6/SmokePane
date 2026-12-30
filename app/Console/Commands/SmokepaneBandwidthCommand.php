<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

class SmokepaneBandwidthCommand extends Command
{
    protected $signature = 'smokepane:bandwidth';
    protected $description = 'Record how much network traffic each server used since the last run';

    public function handle(DaemonServerRepository $daemon): int
    {
        $failed = [];
        $hour = intdiv(time(), 3600) * 3600;
        foreach (Server::query()->with('node')->whereNull('status')->lazyById(100) as $server) {
            // One unreachable node must not slow down every one of its servers.
            if (isset($failed[$server->node_id])) {
                continue;
            }
            try {
                $network = $daemon->setServer($server)->getDetails()['utilization']['network'] ?? null;
            } catch (\Throwable $e) {
                $failed[$server->node_id] = true;
                report($e);
                continue;
            }
            if (!$network) {
                continue;
            }
            $now = ['rx' => (int) $network['rx_bytes'], 'tx' => (int) $network['tx_bytes']];
            $last = DB::table('smokepane_bandwidth_counters')->where('server_id', $server->id)->first();
            DB::table('smokepane_bandwidth_counters')->updateOrInsert(['server_id' => $server->id], $now);
            if (!$last) {
                continue;
            }
            // The counters restart from zero with the container.
            $rx = $now['rx'] >= $last->rx ? $now['rx'] - $last->rx : $now['rx'];
            $tx = $now['tx'] >= $last->tx ? $now['tx'] - $last->tx : $now['tx'];
            if ($rx || $tx) {
                $key = ['server_id' => $server->id, 'hour' => $hour];
                DB::table('smokepane_bandwidth')->insertOrIgnore($key);
                DB::table('smokepane_bandwidth')->where($key)->incrementEach(['rx' => $rx, 'tx' => $tx]);
            }
        }
        DB::table('smokepane_bandwidth')->where('hour', '<', time() - 31 * 86400)->delete();

        return 0;
    }
}
