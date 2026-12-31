<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\DB;
use Pterodactyl\Services\Smokepane\Wiper;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;

class SmokepaneWiperCommand extends Command
{
    protected $signature = 'smokepane:wiper';
    protected $description = 'Run due server wipes';

    public function handle(Wiper $wiper): int
    {
        if (!SmokepaneController::config()['wiper']) {
            return 0;
        }
        // A step stuck for over an hour means the worker died part way.
        DB::table('smokepane_wipes')->where('step', 'busy')->where('step_at', '<', time() - 3600)
            ->update(['step' => null, 'last_status' => 'Failed: the run was interrupted.']);
        $due = DB::table('smokepane_wipes')
            ->whereNotNull('step')
            ->orWhere(fn ($q) => $q->where('enabled', true)->where('next_run_at', '<=', time()))
            ->get();
        foreach ($due as $wipe) {
            if ($wipe->step !== 'busy') {
                $wiper->advance($wipe);
            }
        }

        return 0;
    }
}
