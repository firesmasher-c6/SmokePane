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
        $roles = $admin . 'SmokepaneRolesController::class';
        $news = $admin . 'SmokepaneAnnouncementsController::class';
        $clientNews = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\SmokepaneAnnouncementController::class';
        $mail = $admin . 'SmokepaneEmailController::class';
        $looks = $admin . 'SmokepaneAppearanceController::class';
        $menu = $admin . 'SmokepaneMenuController::class';
        $this->patch('routes/admin.php', [
            "Route::get('/smokepane/menu', [$menu, 'index'])->name('admin.smokepane.menu');",
            "Route::post('/smokepane/menu', [$menu, 'update']);",
            "Route::get('/smokepane/appearance', [$looks, 'index'])->name('admin.smokepane.appearance');",
            "Route::post('/smokepane/appearance', [$looks, 'update']);",
            "Route::get('/smokepane/roles', [$roles, 'index'])->name('admin.smokepane.roles');",
            "Route::post('/smokepane/roles', [$roles, 'update']);",
            "Route::get('/smokepane/addresses', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\SmokepaneAddressController::class, 'index']);",
            "Route::get('/smokepane/announcements', [$news, 'index'])->name('admin.smokepane.announcements');",
            "Route::post('/smokepane/announcements', [$news, 'update']);",
            "Route::get('/smokepane/emails', [$mail, 'index'])->name('admin.smokepane.emails');",
            "Route::post('/smokepane/emails', [$mail, 'update']);",
            "Route::post('/smokepane/emails/test', [$mail, 'test'])->middleware('throttle:5,1')->name('admin.smokepane.emails.test');",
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
            ...$this->guard('admin', 'admin'),
            ...$this->slots(['POST' => '~^admin/servers/view/\\{server[^/]*\\}/build$~']),
        ]);
        // Last in each file, so every route above it is covered.
        $this->patch('routes/api-application.php', [
            ...$this->guard('api/application', 'application'),
            ...$this->slots([
                'POST' => '~^api/application/servers/?$~',
                'PATCH' => '~^api/application/servers/\\{server[^/]*\\}/build$~',
            ]),
        ]);
        $this->buildPage();
        $this->mailListener();
        $this->patch('routes/api-remote.php', $this->guard('api/remote/sftp', 'sftp'));

        $client = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneSplitController::class';
        $account = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\SmokepaneAccountSsoController::class';
        $this->patch('routes/api-client.php', [
            "Route::prefix('/servers/{server}/splits')->middleware([\\Pterodactyl\\Http\\Middleware\\Activity\\ServerSubject::class, \\Pterodactyl\\Http\\Middleware\\Api\\Client\\Server\\AuthenticateServerAccess::class])->group(function () {",
            "    Route::get('/', [$client, 'index']);",
            "    Route::post('/', [$client, 'store']);",
            "    Route::post('/{split}', [$client, 'update']);",
            "    Route::delete('/{split}', [$client, 'delete']);",
            '});',
            "Route::get('/smokepane/avatar/{uuid?}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\SmokepaneAvatarController::class, 'show']);",
            "Route::get('/smokepane/split-map', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\SmokepaneSplitMapController::class, 'index']);",
            "Route::get('/smokepane/announcements', [$clientNews, 'index']);",
            "Route::post('/smokepane/announcements/{id}/dismiss', [$clientNews, 'dismiss']);",
            "Route::prefix('/account/sso')->group(function () {",
            "    Route::get('/', [$account, 'index']);",
            "    Route::post('/{provider}', [$account, 'store'])->middleware('throttle:6,1');",
            "    Route::delete('/{provider}', [$account, 'delete'])->middleware('throttle:6,1');",
            '});',
            "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
            "    if (str_starts_with(\$route->uri(), 'api/client/') && str_ends_with(\$route->uri(), '/files/pull')) {",
            '        $route->middleware(\\Pterodactyl\\Http\\Middleware\\SmokepaneSafePull::class);',
            '    }',
            '}',
        ]);

        $startup = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneStartupController::class';
        $file = base_path('routes/api-client.php');
        if (!$this->option('remove')) {
            $guard = '[\\Pterodactyl\\Http\\Middleware\\Activity\\ServerSubject::class, \\Pterodactyl\\Http\\Middleware\\Api\\Client\\Server\\AuthenticateServerAccess::class]';
            $lines = [
                "Route::prefix('/servers/{server}/bin')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneBinController::class, 'index']);",
                "    Route::post('/restore', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneBinController::class, 'restore'])->middleware('throttle:30,1');",
                "    Route::post('/delete', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneBinController::class, 'delete'])->middleware('throttle:30,1');",
                '});',
                "Route::prefix('/servers/{server}/startup-command')->middleware($guard)->group(function () {",
                "    Route::get('/', [$startup, 'index']);",
                "    Route::put('/', [$startup, 'update']);",
                '});',
                "Route::prefix('/servers/{server}/subdomains')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneSubdomainController::class, 'index']);",
                "    Route::post('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneSubdomainController::class, 'store'])->middleware('throttle:6,1');",
                "    Route::delete('/{subdomain}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneSubdomainController::class, 'delete'])->middleware('throttle:12,1');",
                '});',
                "Route::prefix('/servers/{server}/import')->middleware($guard)->group(function () {",
                "    Route::get('/profiles', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneImportController::class, 'profiles']);",
                "    Route::post('/profiles', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneImportController::class, 'saveProfile']);",
                "    Route::delete('/profiles/{profile}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneImportController::class, 'deleteProfile']);",
                "    Route::post('/scan', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneImportController::class, 'scan'])->middleware('throttle:6,1');",
                "    Route::post('/copy', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneImportController::class, 'copy'])->middleware('throttle:120,1');",
                '});',
                "Route::prefix('/servers/{server}/environment')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEnvironmentController::class, 'index']);",
                "    Route::get('/{name}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEnvironmentController::class, 'show'])->middleware('throttle:60,1');",
                "    Route::post('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEnvironmentController::class, 'store'])->middleware('throttle:30,1');",
                "    Route::delete('/{name}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEnvironmentController::class, 'delete'])->middleware('throttle:30,1');",
                '});',
                "Route::prefix('/servers/{server}/wipes')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneWiperController::class, 'index']);",
                "    Route::post('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneWiperController::class, 'store']);",
                "    Route::post('/{wipe}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneWiperController::class, 'update']);",
                "    Route::post('/{wipe}/run', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneWiperController::class, 'run'])->middleware('throttle:6,1');",
                "    Route::delete('/{wipe}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneWiperController::class, 'delete']);",
                '});',
                "Route::prefix('/servers/{server}/catalog')->middleware($guard)->group(function () {",
                "    Route::get('/curseforge/{kind}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneCatalogController::class, 'search'])->middleware('throttle:60,1');",
                "    Route::get('/curseforge/{kind}/{project}/files', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneCatalogController::class, 'files'])->middleware('throttle:60,1');",
                "    Route::get('/curseforge/{kind}/{project}/files/{file}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneCatalogController::class, 'download'])->middleware('throttle:30,1');",
                "    Route::get('/spigot/{resource}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneCatalogController::class, 'spigot'])->middleware('throttle:30,1');",
                '});',
                "Route::prefix('/servers/{server}/proxies')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneProxyController::class, 'index']);",
                "    Route::post('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneProxyController::class, 'store'])->middleware('throttle:6,1');",
                "    Route::post('/{proxy}/renew', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneProxyController::class, 'renew'])->middleware('throttle:6,1');",
                "    Route::delete('/{proxy}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneProxyController::class, 'delete'])->middleware('throttle:12,1');",
                '});',
                "Route::get('/servers/{server}/bandwidth', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneBandwidthController::class, 'index'])->middleware($guard);",
                "Route::get('/servers/{server}/installers', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneInstallersController::class, 'index'])->middleware($guard);",
                "Route::prefix('/servers/{server}/database-sql')->middleware($guard)->group(function () {",
                "    Route::get('/{databaseId}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneDatabaseSqlController::class, 'export'])->middleware('throttle:6,1');",
                "    Route::post('/{databaseId}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneDatabaseSqlController::class, 'import'])->middleware('throttle:6,1');",
                '});',
                "Route::prefix('/servers/{server}/phpmyadmin')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepanePhpMyAdminController::class, 'index']);",
                "    Route::post('/{databaseId}', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepanePhpMyAdminController::class, 'store'])->middleware('throttle:20,1');",
                '});',
                "Route::prefix('/servers/{server}/egg')->middleware($guard)->group(function () {",
                "    Route::get('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEggChangeController::class, 'index']);",
                "    Route::put('/', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEggChangeController::class, 'update']);",
                "    Route::get('/icon', [\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneEggChangeController::class, 'icon']);",
                '});',
            ];
            // Added inside the block that patch() wrote above, so --remove takes it out too.
            file_put_contents($file, str_replace('// smokepane:end', implode("\n", $lines) . "\n// smokepane:end", file_get_contents($file)));
        }

        if (!$this->option('remove')) {
            file_put_contents($file, str_replace('// smokepane:end', implode("\n", $this->guard('api/client', 'client')) . "\n// smokepane:end", file_get_contents($file)));
        }

        if (!$this->option('remove')) {
            $bin = [
                "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
                "    if (in_array('POST', \$route->methods()) && preg_match('~^api/client/servers/\\{server[^/]*\\}/files/delete$~', \$route->uri())) {",
                '        $route->middleware(\\Pterodactyl\\Http\\Middleware\\SmokepaneRecycleBin::class);',
                '    }',
                '}',
            ];
            file_put_contents($file, str_replace('// smokepane:end', implode("\n", $bin) . "\n// smokepane:end", file_get_contents($file)));
        }
        if (!$this->option('remove')) {
            $lock = [
                "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
                "    if (str_starts_with(\$route->uri(), 'api/client/servers/{server')) {",
                '        $route->middleware(\\Pterodactyl\\Http\\Middleware\\SmokepaneWipeLock::class);',
                '    }',
                '}',
            ];
            file_put_contents($file, str_replace('// smokepane:end', implode("\n", $lock) . "\n// smokepane:end", file_get_contents($file)));
        }
        if (!$this->option('remove')) {
            $dotenv = '\\Pterodactyl\\Http\\Controllers\\Api\\Client\\Servers\\SmokepaneDotEnvController::class';
            $guard = '[\\Pterodactyl\\Http\\Middleware\\Activity\\ServerSubject::class, \\Pterodactyl\\Http\\Middleware\\Api\\Client\\Server\\AuthenticateServerAccess::class]';
            $env = [
                "Route::prefix('/servers/{server}/env-file')->middleware($guard)->group(function () {",
                "    Route::get('/', [$dotenv, 'index']);",
                "    Route::post('/', [$dotenv, 'update']);",
                '});',
                "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
                "    if (str_starts_with(\$route->uri(), 'api/client/servers/{server') && str_contains(\$route->uri(), '/files/')) {",
                '        $route->middleware(\\Pterodactyl\\Http\\Middleware\\SmokepaneDotEnv::class);',
                '    }',
                '}',
            ];
            file_put_contents($file, str_replace('// smokepane:end', implode("\n", $env) . "\n// smokepane:end", file_get_contents($file)));
        }
        $this->denylist();

        $sso = '\\Pterodactyl\\Http\\Controllers\\Auth\\SmokepaneSsoController::class';
        $turnstile = '\\Pterodactyl\\Http\\Middleware\\SmokepaneTurnstile::class';
        $register = '\\Pterodactyl\\Http\\Controllers\\Auth\\SmokepaneRegisterController::class';
        $this->patch('routes/auth.php', [
            "Route::post('/register', [$register, 'store'])->middleware(['recaptcha', 'throttle:5,10']);",
            "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
            "    if (in_array('POST', \$route->methods()) && in_array(\$route->uri(), ['auth/login', 'auth/login/checkpoint', 'auth/password', 'auth/password/reset', 'auth/register'])) {",
            "        \$route->middleware($turnstile);",
            '    }',
            '}',
            "Route::post('/smokepane-pma', [\\Pterodactyl\\Http\\Controllers\\Auth\\SmokepanePhpMyAdminController::class, 'redeem'])->withoutMiddleware(['guest', \\Pterodactyl\\Http\\Middleware\\VerifyCsrfToken::class])->middleware('throttle:60,1');",
            "Route::get('/sso/{provider}', [$sso, 'redirect'])->withoutMiddleware('guest');",
            "Route::get('/sso/{provider}/callback', [$sso, 'callback'])->withoutMiddleware('guest');",
        ]);

        $this->schedule();

        $this->call('route:clear');
        $this->info($this->option('remove') ? 'Smokepane routes removed.' : 'Smokepane routes added.');

        return 0;
    }

    /** Route file lines that put the admin role guard on every route under a prefix. */
    private function guard(string $prefix, string $area): array
    {
        return [
            "foreach (app('router')->getRoutes()->getRoutes() as \$route) {",
            "    if (\$route->uri() === '$prefix' || str_starts_with(\$route->uri(), '$prefix/')) {",
            "        \\Pterodactyl\\Http\\Middleware\\SmokepaneRoleGuard::attach(\$route, '$area');",
            '    }',
            '}',
        ];
    }

    /** Route file lines that save split and subdomain slots on the matching routes. */
    private function slots(array $matches): array
    {
        $lines = [];
        foreach ($matches as $method => $pattern) {
            $lines[] = "foreach (app('router')->getRoutes()->getRoutes() as \$route) {";
            $lines[] = "    if (in_array('$method', \$route->methods()) && preg_match('$pattern', \$route->uri())) {";
            $lines[] = '        $route->middleware(\\Pterodactyl\\Http\\Middleware\\SmokepaneSlots::class);';
            $lines[] = '    }';
            $lines[] = '}';
        }

        return $lines;
    }

    /** Puts the two slot fields beside the database limit on Build Configuration. */
    private function buildPage(): void
    {
        $file = base_path('resources/views/admin/servers/view/build.blade.php');
        $clean = preg_replace('/\{\{-- smokepane:start --\}\}.*?\{\{-- smokepane:end --\}\}\r?\n/s', '', file_get_contents($file));
        if (!$this->option('remove')) {
            $label = strpos($clean, 'for="database_limit"');
            $at = $label === false ? false : strrpos(substr($clean, 0, $label), '<div class="form-group');
            if ($at === false) {
                $this->warn('Could not add the slot fields to Build Configuration.');

                return;
            }
            $clean = substr_replace($clean, "{{-- smokepane:start --}}@include('admin.smokepane-slots'){{-- smokepane:end --}}\n", $at, 0);
        }
        file_put_contents($file, $clean);
    }

    /** Has Wings hide the recycle bin from the file manager and SFTP. */
    private function denylist(): void
    {
        $file = base_path('app/Services/Servers/ServerConfigurationStructureService.php');
        $stock = "'file_denylist' => \$server->egg->inherit_file_denylist,";
        $ours = "'file_denylist' => \\Pterodactyl\\Services\\Smokepane\\RecycleBin::denylist(\$server->egg->inherit_file_denylist),";
        $code = str_replace($ours, $stock, file_get_contents($file));
        if (!$this->option('remove')) {
            $code = str_replace($stock, $ours, $code, $found);
            if (!$found) {
                $this->warn('Could not hide the recycle bin; deleted files will be removed as before.');
            }
        }
        file_put_contents($file, $code);
    }

    private function schedule(): void
    {
        $file = base_path('app/Console/Kernel.php');
        $clean = preg_replace('/[ \t]*\/\/ smokepane:start.*?\/\/ smokepane:end\r?\n/s', '', file_get_contents($file));
        if (!$this->option('remove')) {
            $block = "        // smokepane:start\n        \$schedule->command('smokepane:sync-rules')->everyFiveMinutes()->withoutOverlapping();\n        \$schedule->command('smokepane:bandwidth')->everyFiveMinutes()->withoutOverlapping();\n        \$schedule->command('smokepane:bin-clean')->hourly()->withoutOverlapping();\n        \$schedule->command('smokepane:wiper')->everyMinute()->withoutOverlapping();\n        // smokepane:end\n";
            $clean = preg_replace_callback('/function schedule\(Schedule \$schedule\): void\s*\{\r?\n/', fn ($m) => $m[0] . $block, $clean, 1, $found);
            if (!$found) {
                $this->warn('Could not add the rule check to the scheduler. Run smokepane:sync-rules from cron instead.');
            }
        }
        file_put_contents($file, $clean);
    }

    private function mailListener(): void
    {
        $file = base_path('app/Providers/AppServiceProvider.php');
        $clean = preg_replace('~[ \t]*// smokepane:mail\R[^\n]*\R~', '', file_get_contents($file));
        if (!$this->option('remove')) {
            // class_exists keeps the panel booting if the theme's files are gone.
            $lines = "        // smokepane:mail\n        if (class_exists(\\Pterodactyl\\Services\\Smokepane\\MailTheme::class)) { \\Pterodactyl\\Services\\Smokepane\\MailTheme::register(); }\n";
            $clean = preg_replace_callback('~function boot\([^)]*\)[^{]*\{\R~', fn ($m) => $m[0] . $lines, $clean, 1, $found);
            if (!$found) {
                $this->warn('Could not turn on custom email templates.');

                return;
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
