<?php

namespace Pterodactyl\Http\Controllers\Admin;

use Pterodactyl\Models\Egg;
use Illuminate\Http\Request;
use Pterodactyl\Models\Nest;
use Illuminate\Http\UploadedFile;
use Prologue\Alerts\AlertsMessageBag;
use Pterodactyl\Http\Controllers\Controller;
use Pterodactyl\Services\Smokepane\EggCatalog;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Services\Eggs\EggDeletionService;
use Pterodactyl\Services\Nests\NestCreationService;
use Pterodactyl\Services\Eggs\Sharing\EggImporterService;
use Pterodactyl\Services\Eggs\Sharing\EggUpdateImporterService;

class SmokepaneEggController extends Controller
{
    public function index(AlertsMessageBag $alert)
    {
        $catalog = EggCatalog::cached() ?? $this->load($alert);
        $installed = $this->installed($catalog['eggs'] ?? []);

        return view('admin.smokepane-eggs', [
            'catalog' => $catalog,
            'installed' => $installed,
            'nests' => Nest::query()->orderBy('name')->get(),
        ]);
    }

    public function refresh(AlertsMessageBag $alert)
    {
        if ($this->load($alert)) {
            $alert->success('Catalog refreshed.')->flash();
        }

        return redirect()->route('admin.smokepane.eggs');
    }

    public function install(
        Request $request,
        AlertsMessageBag $alert,
        EggImporterService $importer,
        EggUpdateImporterService $updater,
        NestCreationService $nests
    ) {
        $data = $request->validate(['egg' => 'required|string|size:40', 'nest' => 'nullable|integer|exists:nests,id']);
        $item = EggCatalog::cached()['eggs'][$data['egg']] ?? null;
        if (!$item) {
            return $this->respond($request, $alert, false, 'That egg is no longer in the catalog. Refresh and try again.');
        }
        $tmp = tempnam(sys_get_temp_dir(), 'spegg');
        try {
            file_put_contents($tmp, $item['raw']);
            $file = new UploadedFile($tmp, 'egg.json', 'application/json', UPLOAD_ERR_OK, true);
            $id = $this->installed(EggCatalog::cached()['eggs'])[$data['egg']] ?? null;
            $existing = $id ? Egg::query()->find($id) : null;
            if ($existing) {
                abort_unless(\Pterodactyl\Services\Smokepane\Roles::can($request->user(), 'eggcatalog.update'), 403, 'Your admin role cannot update eggs.');
                $updater->handle($existing, $file);
                $this->remember($data['egg'], $existing->id);
                $ok = true;
                $message = $item['name'] . ' updated.';
            } else {
                $nest = $data['nest'] ?? null;
                $nest ??= Nest::query()->where('name', $item['category'])->value('id')
                    ?? $nests->handle(['name' => $item['category'], 'description' => 'Installed from the egg catalog.'])->id;
                $this->remember($data['egg'], $importer->handle($file, (int) $nest)->id);
                $ok = true;
                $message = $item['name'] . ' installed.';
            }
        } catch (\Throwable $e) {
            report($e);
            $ok = false;
            $message = 'Could not install ' . $item['name'] . ': ' . $e->getMessage();
        } finally {
            @unlink($tmp);
        }

        return $this->respond($request, $alert, $ok, $message);
    }

    public function delete(Request $request, AlertsMessageBag $alert, EggDeletionService $deleter)
    {
        $data = $request->validate(['egg' => 'required|string|size:40']);
        $id = $this->installed(EggCatalog::cached()['eggs'] ?? [])[$data['egg']] ?? null;
        $egg = $id ? Egg::query()->find($id) : null;
        if (!$egg) {
            return $this->respond($request, $alert, false, 'That egg is not installed.');
        }
        try {
            // Refuses while servers or child eggs still depend on it.
            $deleter->handle($egg->id);
            $this->remember($data['egg'], null);
            $ok = true;
            $message = $egg->name . ' removed.';
        } catch (DisplayException $e) {
            $ok = false;
            $message = 'Could not remove ' . $egg->name . ': ' . $e->getMessage();
        }

        return $this->respond($request, $alert, $ok, $message);
    }

    /**
     * Catalog id => panel egg id. Name and author alone are shared between variants, so an egg
     * counts as installed only if it was installed from that entry, or its startup matches too.
     */
    private function installed(array $catalog): array
    {
        $eggs = Egg::query()->get(['id', 'name', 'author', 'startup'])->keyBy('id');
        $found = [];
        $claimed = [];
        foreach ($this->records() as $key => $id) {
            if (isset($catalog[$key], $eggs[$id]) && $eggs[$id]->author === $catalog[$key]['author']) {
                $found[$key] = $id;
                $claimed[$id] = true;
            }
        }
        $normal = fn ($value) => trim(str_replace("\r\n", "\n", (string) $value));
        $signature = fn ($name, $author, $startup) => sha1(json_encode([$name, $author, $normal($startup)]));
        $unclaimed = [];
        foreach ($eggs as $egg) {
            if (!isset($claimed[$egg->id])) {
                $unclaimed[$signature($egg->name, $egg->author, $egg->startup)] = $egg->id;
            }
        }
        foreach ($catalog as $key => $item) {
            $raw = json_decode($item['raw'], true);
            $hash = $signature($item['name'], $item['author'], $raw['startup'] ?? '');
            if (!isset($found[$key]) && isset($unclaimed[$hash])) {
                $found[$key] = $unclaimed[$hash];
                unset($unclaimed[$hash]);
            }
        }

        return $found;
    }

    private function records(): array
    {
        $file = storage_path('app/smokepane-eggs-installed.json');

        return is_readable($file) ? (json_decode(file_get_contents($file), true) ?: []) : [];
    }

    private function remember(string $key, ?int $id): void
    {
        $records = $this->records();
        if ($id) {
            $records[$key] = $id;
        } else {
            unset($records[$key]);
        }
        file_put_contents(storage_path('app/smokepane-eggs-installed.json'), json_encode($records), LOCK_EX);
    }

    private function respond(Request $request, AlertsMessageBag $alert, bool $ok, string $message)
    {
        if ($request->expectsJson()) {
            return response()->json(['ok' => $ok, 'message' => $message], $ok ? 200 : 422);
        }
        $alert->{$ok ? 'success' : 'danger'}(e($message))->flash();

        return back();
    }

    private function load(AlertsMessageBag $alert): ?array
    {
        try {
            return EggCatalog::refresh();
        } catch (\Throwable $e) {
            report($e);
            $alert->danger('Could not download the egg catalog. Check that the panel can reach github.com, then refresh.')->flash();

            return null;
        }
    }
}
