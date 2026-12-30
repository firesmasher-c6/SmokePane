<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Pterodactyl\Services\Smokepane\RecycleBin;

class SmokepaneBinCommand extends Command
{
    protected $signature = 'smokepane:bin-clean';
    protected $description = 'Permanently delete recycle bin entries older than three days';

    public function handle(RecycleBin $bin): int
    {
        $bin->clean();

        return 0;
    }
}
