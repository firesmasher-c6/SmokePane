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
        $eggs = $admin . 'SmokepaneEggController::class';
        $rules = $admin . 'SmokepaneRulesController::class';
        $this->patch('routes/admin.php', [
            "Route::get('/smokepane/rules', [$rules, 'index'])->name('admin.smokepane.rules');",
            "Route::post('/smokepane/rules', [$rules, 'update']);",
            "Route::post('/smokepane/rules/sync', [$rules, 'sync'])->name('admin.smokepane.rules.sync');",
            "Route::get('/smokepane/eggs', [$eggs, 'index'])->name('admin.smokepane.eggs');",
            "Route::post('/smokepane/eggs', [$eggs, 'install']);",
            "Route::delete('/smokepane/eggs', [$eggs, 'delete'])->name('admin.smokepane.eggs.delete');",
            "Route::post('/smokepane/eggs/refresh', [$eggs, 'refresh'])->name('admin.smokepane.eggs.refresh');",
            "Route::get('/smokepane', [$main, 'index'])->name('admin.smokepane');",
            "Route::post('/smokepane', [$main, 'update']);",
            "Route::get('/smokepane/splitter', [$splitter, 'index'])->name('admin.smokepane.splitter');",
            "Route::post('/smokepane/splitter', [$splitter, 'update']);",
            "Route::post('/smokepane/splitter/assign', [$splitter, 'assign'])->name('admin.smokepane.splitter.assign');",
        ]);

        $client = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneSplitController::class';
        $account = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\SmokepaneAccountSsoController::class';
        $this->patch('routes/api-client.php', [
            "Route::prefix('/servers/{server}/splits')->middleware([\\Pterodactyl\\Http\\Middleware\\Activity\\ServerSubject::class, \\Pterodactyl\\Http\\Middleware\\Api\\Client\\Server\\AuthenticateServerAccess::class])->group(function () {",
            "    Route::get('/', [$client, 'index']);",
            "    Route::post('/', [$client, 'store']);",
            "    Route::post('/{split}', [$client, 'update']);",
            "    Route::delete('/{split}', [$client, 'delete']);",
            '});',
            "Route::prefix('/account/sso')->group(function () {",
            "    Route::get('/', [$account, 'index']);",
            "    Route::post('/{provider}', [$account, 'store'])->middleware('throttle:6,1');",
            "    Route::delete('/{provider}', [$account, 'delete'])->middleware('throttle:6,1');",
            '});',
        ]);

        $startup = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneStartupController::class';
        $file = base_path('routes/api-client.php');
        if (!$this->option('remove')) {
            $guard = '[\\Pterodactyl\\Http\\Middleware\\Activity\\ServerSubject::class, \\Pterodactyl\\Http\\Middleware\\Api\\Client\\Server\\AuthenticateServerAccess::class]';
            $lines = [
                "Route::prefix('/servers/{server}/startup-command')->middleware($guard)->group(function () {",
                "    Route::get('/', [$startup, 'index']);",
                "    Route::put('/', [$startup, 'update']);",
                '});',
                "Route::prefix('/servers/{server}/egg')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEggChangeController::class, 'index']);",
                "    Route::put('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEggChangeController::class, 'update']);",
                '});',
            ];
            // Added inside the block that patch() wrote above, so --remove takes it out too.
            file_put_contents($file, str_replace('// smokepane:end', implode("\n", $lines) . "\n// smokepane:end", file_get_contents($file)));
        }

        $sso = '\\Pterodactyl\\Http\\Controllers\\Auth\\SmokepaneSsoController::class';
        $turnstile = '\\Pterodactyl\\Http\\Middleware\\SmokepaneTurnstile::class';
        $this->patch('routes/auth.php', [
            "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
            "    if (in_array('POST', \$route->methods()) && in_array(\$route->uri(), ['auth/login', 'auth/password'])) {",
            "        \$route->middleware($turnstile);",
            '    }',
            '}',
            "Route::get('/sso/{provider}', [$sso, 'redirect'])->withoutMiddleware('guest');",
            "Route::get('/sso/{provider}/callback', [$sso, 'callback'])->withoutMiddleware('guest');",
        ]);

        $this->schedule();

        $this->call('route:clear');
        $this->info($this->option('remove') ? 'Smokepane routes removed.' : 'Smokepane routes added.');

        return 0;
    }

    private function schedule(): void
    {
        $file = base_path('app/Console/Kernel.php');
        $clean = preg_replace('/[ \t]*\/\/ smokepane:start.*?\/\/ smokepane:end\r?\n/s', '', file_get_contents($file));
        if (!$this->option('remove')) {
            $block = "        // smokepane:start\n        \$schedule->command('smokepane:sync-rules')->everyFiveMinutes()->withoutOverlapping();\n        // smokepane:end\n";
            $clean = preg_replace_callback('/function schedule\(Schedule \$schedule\): void\s*\{\r?\n/', fn ($m) => $m[0] . $block, $clean, 1, $found);
            if (!$found) {
                $this->warn('Could not add the rule check to the scheduler. Run smokepane:sync-rules from cron instead.');
            }
        }
        file_put_contents($file, $clean);
    }

    private function patch(string $path, array $lines): void
    {
        $file = base_path($path);
        $clean = preg_replace('/\n?\/\/ smokepane:start.*?\/\/ smokepane:end\n/s', '', file_get_contents($file));
        $block = "\n// smokepane:start\n" . implode("\n", $lines) . "\n// smokepane:end\n";
        file_put_contents($file, $this->option('remove') ? $clean : rtrim($clean, "\n") . "\n" . $block);
    }
}
