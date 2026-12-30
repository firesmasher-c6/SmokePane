<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Services\Smokepane\SsoRules;

class SmokepaneSyncRulesCommand extends Command
{
    protected $signature = 'smokepane:sync-rules';
    protected $description = 'Apply the SSO rules to every user with a linked account';

    public function handle(): int
    {
        $result = SsoRules::syncAll();
        $this->info("Checked {$result['users']} users, " . count($result['errors']) . ' errors.');
        array_map(fn ($e) => $this->error($e), $result['errors']);

        return 0;
    }
}
