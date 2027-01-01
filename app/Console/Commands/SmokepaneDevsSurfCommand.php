<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Services\Smokepane\DevsSurf;
use Pterodactyl\Services\Smokepane\Subdomains;

class SmokepaneDevsSurfCommand extends Command
{
    protected $signature = 'smokepane:devs-test {domain}';

    protected $description = 'Prints the raw devs.surf record list for a domain.';

    public function handle(): int
    {
        $token = Subdomains::config()['devs_token'];
        $token = $token ? Crypt::decryptString($token) : $this->secret('devs.surf API token');
        try {
            $this->line(DevsSurf::call($token, 'list_dns_records', ['domain' => $this->argument('domain')]));
        } catch (\Throwable $e) {
            $this->error($e->getMessage());

            return 1;
        }

        return 0;
    }
}
