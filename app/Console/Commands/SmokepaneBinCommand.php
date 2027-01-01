<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Services\Smokepane\RecycleBin;

class SmokepaneBinCommand extends Command
{
    protected $signature = 'smokepane:bin-clean';
    protected $description = 'Permanently delete recycle bin entries older than the configured retention';

    public function handle(RecycleBin $bin): int
    {
        $bin->clean();
        \Pterodactyl\Services\Smokepane\Subdomains::sweep();
        \Pterodactyl\Services\Smokepane\Subdomains::resync();

        return 0;
    }
}
