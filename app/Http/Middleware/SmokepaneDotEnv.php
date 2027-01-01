<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Services\Smokepane\DotEnv;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;

/** Keeps .env values hidden in the file manager. Only the owner can reveal or take a copy of them. */
class SmokepaneDotEnv
{
    public function handle(Request $request, Closure $next): mixed
    {
        $server = $request->route('server');
        $user = $request->user();
        if (!$server instanceof \Pterodactyl\Models\Server || !$user) {
            return $next($request);
        }
        $action = basename((string) $request->route()->uri());
        $owner = $user->id === $server->owner_id;
        $file = (string) $request->query('file', '');

        if (!$owner) {
            $paths = match ($action) {
                'download' => [$file],
                'copy' => [(string) $request->input('location')],
                'rename' => $this->under($request, array_column((array) $request->input('files'), 'from')),
                'compress' => $this->under($request, (array) $request->input('files')),
                default => [],
            };
            foreach ($paths as $path) {
                abort_if(is_string($path) && DotEnv::is($path), 403, 'Only the server owner can copy or download .env files.');
            }
        }

        // A folder can carry a .env file into an archive, so look inside what is being compressed.
        if (!$owner && $action === 'compress') {
            abort_if($this->holdsEnv($server, $this->under($request, (array) $request->input('files'))), 403, 'Only the server owner can archive folders that hold .env files.');
        }

        // Renaming or downloading onto /.env adds startup variables, the same as saving it.
        if (in_array($action, ['rename', 'pull'], true) && !$user->can(\Pterodactyl\Models\Permission::ACTION_STARTUP_UPDATE, $server)) {
            if ($action === 'rename') {
                $targets = $this->under($request, array_column((array) $request->input('files'), 'to'));
            } else {
                $directory = (string) $request->input('directory');
                // Fix the name here, so the remote server cannot choose it.
                $name = (string) $request->input('filename')
                    ?: (basename(rawurldecode((string) parse_url((string) $request->input('url'), PHP_URL_PATH))) ?: 'download');
                $request->merge(['filename' => $name, 'use_header' => false]);
                $targets = ["$directory/$name"];
            }
            foreach ($targets as $target) {
                abort_if(is_string($target) && DotEnv::clean($target) === '.env', 403, 'Saving /.env needs the startup update permission.');
            }
        }

        if (!DotEnv::is($file) || !in_array($action, ['contents', 'write'], true)) {
            return $next($request);
        }

        if ($action === 'write') {
            // The root .env adds startup variables.
            abort_if(
                DotEnv::clean($file) === '.env' && !$user->can(\Pterodactyl\Models\Permission::ACTION_STARTUP_UPDATE, $server),
                403,
                'Saving /.env needs the startup update permission.'
            );
            $content = $request->getContent();
            if (str_contains($content, DotEnv::MASK)) {
                // Fails the save if the old file cannot be read, so the mask never replaces real values.
                $old = app(DaemonFileRepository::class)->setServer($server)->getContent($file);
                $request->initialize(
                    $request->query->all(), $request->request->all(), $request->attributes->all(),
                    $request->cookies->all(), $request->files->all(), $request->server->all(), DotEnv::restore($content, $old)
                );
            }
            $response = $next($request);
            Cache::forget(DotEnv::cacheKey($server) . ':fresh');
            rescue(fn () => app(DaemonServerRepository::class)->setServer($server)->sync());

            return $response;
        }

        $response = $next($request);
        if ($response->isSuccessful() && !($owner && Cache::has("smokepane-reveal:$user->id:$server->id"))) {
            $response->setContent(DotEnv::mask((string) $response->getContent()));
        }

        return $response;
    }

    /** Refuses (true) when a .env file is inside one of the folders, or there are too many to check. */
    private function holdsEnv(\Pterodactyl\Models\Server $server, array $paths): bool
    {
        $files = app(DaemonFileRepository::class)->setServer($server);
        $wanted = [];
        foreach ($paths as $path) {
            if (is_string($path)) {
                $wanted[DotEnv::clean($path)] = true;
            }
        }
        // The selection may name folders or files, so find out which from their parents.
        $queue = [];
        $parents = [];
        foreach (array_keys($wanted) as $path) {
            $path = (string) $path;
            if ($path === '') {
                $queue[] = '';
                continue;
            }
            $parents[str_contains($path, '/') ? dirname($path) : ''][basename($path)] = true;
        }
        $reads = 0;
        foreach ($parents as $parent => $names) {
            if (++$reads > 300) {
                return true;
            }
            foreach ($files->getDirectory('/' . $parent) as $entry) {
                if (isset($names[$entry['name']]) && !empty($entry['directory'])) {
                    $queue[] = ltrim("$parent/{$entry['name']}", '/');
                }
            }
        }
        while ($queue) {
            if (++$reads > 300) {
                return true;
            }
            $folder = array_pop($queue);
            foreach ($files->getDirectory('/' . $folder) as $entry) {
                $path = ltrim("$folder/{$entry['name']}", '/');
                if (!empty($entry['directory'])) {
                    $queue[] = $path;
                } elseif (DotEnv::is($path)) {
                    return true;
                }
            }
        }

        return false;
    }

    /** Names are relative to the request's root folder. */
    private function under(Request $request, array $names): array
    {
        $root = (string) $request->input('root', '/');

        return array_map(fn ($name) => is_string($name) ? "$root/$name" : $name, $names);
    }
}
