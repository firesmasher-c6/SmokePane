<?php

namespace Pterodactyl\Console\Commands;

use Illuminate\Console\Command;

class SmokepaneInjectCommand extends Command
{
    protected $signature = 'smokepane:inject {--remove}';
    protected $description = 'Add or remove the Smokepane lines in the panel route files';

    public function handle(): int
    {
        $admin = '\\Pterodactyl\\Http\\Controllers\\Admin\\';
        $main = $admin . 'SmokepaneController::class';
        $splitter = $admin . 'SmokepaneSplitterController::class';
        $this->patch('routes/admin.php', [
            "Route::get('/smokepane', [$main, 'index'])->name('admin.smokepane');",
            "Route::post('/smokepane', [$main, 'update']);",
            "Route::get('/smokepane/splitter', [$splitter, 'index'])->name('admin.smokepane.splitter');",
            "Route::post('/smokepane/splitter', [$splitter, 'update']);",
            "Route::post('/smokepane/splitter/assign', [$splitter, 'assign'])->name('admin.smokepane.splitter.assign');",
        ]);

        $client = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneSplitController::class';
        $this->patch('routes/api-client.php', [
            "Route::prefix('/servers/{server}/splits')->middleware([\\Pterodactyl\\Http\\Middleware\\Activity\\ServerSubject::class, \\Pterodactyl\\Http\\Middleware\\Api\\Client\\Server\\AuthenticateServerAccess::class])->group(function () {",
            "    Route::get('/', [$client, 'index']);",
            "    Route::post('/', [$client, 'store']);",
            "    Route::post('/{split}', [$client, 'update']);",
            "    Route::delete('/{split}', [$client, 'delete']);",
            '});',
        ]);

        $this->call('route:clear');
        $this->info($this->option('remove') ? 'Smokepane routes removed.' : 'Smokepane routes added.');

        return 0;
    }

    private function patch(string $path, array $lines): void
    {
        $file = base_path($path);
        $clean = preg_replace('/\n?\/\/ smokepane:start.*?\/\/ smokepane:end\n/s', '', file_get_contents($file));
        $block = "\n// smokepane:start\n" . implode("\n", $lines) . "\n// smokepane:end\n";
        file_put_contents($file, $this->option('remove') ? $clean : rtrim($clean, "\n") . "\n" . $block);
    }
}
