<?php

namespace Pterodactyl\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Pterodactyl\Facades\Activity;
use Pterodactyl\Models\Permission;
use Pterodactyl\Services\Smokepane\RecycleBin;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;

/** Turns the file manager's delete into a move to the recycle bin. */
class SmokepaneRecycleBin
{
    public function __construct(private RecycleBin $bin)
    {
    }

    public function handle(Request $request, Closure $next): mixed
    {
        if (!RecycleBin::enabled()) {
            return $next($request);
        }
        $server = $request->route('server');
        abort_unless($request->user()->can(Permission::ACTION_FILE_DELETE, $server), 403);
        $data = $request->validate([
            'root' => ['required', 'nullable', 'string', 'not_regex:~(^|/)\.\.(/|$)~'],
            'files' => 'required|array|max:1000',
            // Nothing that could climb out of the folder it is moved into.
            'files.*' => ['required', 'string', 'not_regex:~(^|/)\.{1,2}(/|$)|^/*$~'],
        ]);
        if (!$this->bin->ready($server)) {
            return $next($request);
        }
        $root = (string) $data['root'];
        [$purge, $keep] = collect($data['files'])->partition(fn ($file) => RecycleBin::skipped("$root/" . trim($file, '/')));
        if ($keep->isEmpty()) {
            return $next($request);
        }
        if ($purge->isNotEmpty()) {
            app(DaemonFileRepository::class)->setServer($server)->deleteFiles($root ?: '/', $purge->values()->all());
        }
        $this->bin->trash($server, $root, $keep->values()->all());
        Activity::event('server:file.delete')->property('directory', $data['root'])->property('files', $data['files'])->log();

        return response()->noContent();
    }
}
