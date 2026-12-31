<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Egg;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Allocation;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Cache;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Services\Servers\ServerCreationService;
use Pterodactyl\Services\Servers\ServerDeletionService;
use Pterodactyl\Repositories\Wings\DaemonServerRepository;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;

class SplitService
{
    /** request key => servers column */
    public const RESOURCES = [
        'memory' => 'memory', 'cpu' => 'cpu', 'disk' => 'disk',
        'databases' => 'database_limit', 'allocations' => 'allocation_limit', 'backups' => 'backup_limit',
    ];

    public static function settings(): array
    {
        $config = SmokepaneController::config();

        return array_merge(
            ['default' => 0, 'memory' => 512, 'cpu' => 25, 'disk' => 1024, 'databases' => 0, 'allocations' => 0, 'backups' => 0],
            (array) ($config['split'] ?? []),
            ['enabled' => (bool) ($config['splitter'] ?? false)]
        );
    }

    public static function limit(Server $server): int
    {
        $own = DB::table('smokepane_split_limits')->where('server_id', $server->id)->value('splits');

        return (int) ($own ?? self::settings()['default']);
    }

    public static function parentOf(Server $server): ?int
    {
        return DB::table('smokepane_splits')->where('server_id', $server->id)->value('parent_id');
    }

    public static function children(Server $server)
    {
        return Server::query()->whereIn('id', DB::table('smokepane_splits')->where('parent_id', $server->id)->pluck('server_id'))->get();
    }

    public static function eggs(Server $parent)
    {
        // The main server's own type comes first so the form starts on it. The rest of its nest
        // is offered only while owners are allowed to change eggs.
        $any = (bool) \Pterodactyl\Http\Controllers\Admin\SmokepaneController::config()['eggchange'];

        return Egg::query()->where('nest_id', $parent->nest_id)
            ->when(!$any, fn ($query) => $query->where('id', $parent->egg_id))->orderBy('name')->get()
            ->sortByDesc(fn (Egg $egg) => $egg->id === $parent->egg_id)->values();
    }

    /** What the server already uses of a countable resource; a limit can never drop below it. */
    public static function used(Server $server, string $key): int
    {
        return match ($key) {
            'databases' => $server->databases()->count(),
            'backups' => $server->backups()->count(),
            'allocations' => max(0, $server->allocations()->count() - 1),
            default => 0,
        };
    }

    /** Smallest value a server (parent or split) may hold for a resource. */
    public static function floor(Server $server, string $key): int
    {
        return max((int) self::settings()[$key], self::used($server, $key));
    }

    /** The server's ports other than its primary one. */
    public static function extraPorts(Server $server)
    {
        return Allocation::query()->where('server_id', $server->id)->where('id', '!=', $server->allocation_id)
            ->orderBy('port')->pluck('id');
    }

    /** Picks ports the main server can give away. Splits never use the node's unassigned ports. */
    private function take(Server $parent, int $count): array
    {
        $ports = self::extraPorts($parent);
        $keep = (int) self::settings()['allocations'];
        if ($ports->count() - $count < $keep) {
            throw new DisplayException("Not enough ports: this needs $count of the main server's extra ports, and it must keep $keep. It has {$ports->count()}.");
        }

        return $ports->reverse()->take($count)->values()->all();
    }

    private function move(array $ports, Server $to): void
    {
        Allocation::query()->whereIn('id', $ports)->update(['server_id' => $to->id, 'notes' => null]);
    }

    public function create(Server $parent, array $input): Server
    {
        return $this->locked($parent, function (Server $parent) use ($input) {
            if (DB::table('smokepane_splits')->where('parent_id', $parent->id)->count() >= self::limit($parent)) {
                throw new DisplayException('This server has no splits left.');
            }
            $egg = self::eggs($parent)->firstWhere('id', (int) $input['egg_id']);
            if (!$egg) {
                throw new DisplayException('That server type is not allowed.');
            }
            $values = [];
            foreach (self::RESOURCES as $key => $column) {
                $values[$column] = (int) $input[$key];
                if ($values[$column] < self::settings()[$key]) {
                    throw new DisplayException("The minimum for $key is " . self::settings()[$key] . '.');
                }
                if ($key !== 'allocations') {
                    $this->ensure($parent, $key, (int) $parent->$column - $values[$column]);
                }
            }
            // One port becomes the split's address, the rest are its extra ports.
            $ports = $this->take($parent, 1 + $values['allocation_limit']);
            $taken = $values;
            $taken['allocation_limit'] = min((int) $parent->allocation_limit, count($ports));

            $same = $egg->id === $parent->egg_id;
            // An egg may inherit its startup command from another egg.
            $startup = $same ? $parent->startup : ($egg->startup ?: optional($egg->configFrom)->startup);
            $images = array_values((array) $egg->docker_images);
            if (!$startup || (!$same && !$images)) {
                throw new DisplayException('That server type is missing a Docker image or startup command. Ask an administrator.');
            }
            $environment = $same
                ? $parent->variables->mapWithKeys(fn ($v) => [$v->env_variable => $v->server_value ?? $v->default_value])->all()
                : $egg->variables()->pluck('default_value', 'env_variable')->all();

            $this->shift($parent, $taken, -1);
            try {
                $child = app(ServerCreationService::class)->handle(array_merge($values, [
                    'name' => $input['name'],
                    'owner_id' => $parent->owner_id,
                    'node_id' => $parent->node_id,
                    'allocation_id' => $ports[0],
                    'allocation_additional' => array_slice($ports, 1),
                    'egg_id' => $egg->id,
                    'nest_id' => $egg->nest_id,
                    'startup' => $startup,
                    'image' => $same ? $parent->image : $images[0],
                    'environment' => $environment,
                    'swap' => 0,
                    'io' => $parent->io,
                    'oom_disabled' => $parent->oom_disabled,
                    'start_on_completion' => false,
                ]));
            } catch (\Throwable $exception) {
                $this->move($ports, $parent);
                $this->shift($parent, $taken, 1);
                $this->sync($parent);
                throw $exception;
            }
            DB::table('smokepane_splits')->insert([
                'parent_id' => $parent->id, 'server_id' => $child->id,
                'shortfall' => $values['allocation_limit'] + 1 - $taken['allocation_limit'],
            ]);
            $this->sync($parent);

            return $child;
        });
    }

    public function update(Server $parent, Server $child, array $input): void
    {
        $this->locked($parent, function (Server $parent) use ($child, $input) {
            $child->refresh();
            $parentValues = $childValues = [];
            $shortfall = 0;
            foreach (self::RESOURCES as $key => $column) {
                $value = (int) $input[$key];
                $delta = $value - (int) $child->$column;
                // Only a changed value is checked, so raising a minimum later does not block other edits.
                $floor = $key === 'allocations' ? (int) self::settings()[$key] : self::floor($child, $key);
                if ($delta !== 0 && $value < $floor) {
                    throw new DisplayException("The split needs at least $floor $key.");
                }
                if ($delta > 0 && $key !== 'allocations') {
                    $this->ensure($parent, $key, (int) $parent->$column - $delta);
                }
                $childValues[$column] = $value;
                $parentValues[$column] = max(0, (int) $parent->$column - $delta);
                if ($key === 'allocations') {
                    // Track what was never taken from, or has now been returned to, the main server.
                    $row = DB::table('smokepane_splits')->where('server_id', $child->id);
                    $owed = (int) $row->value('shortfall');
                    $shortfall = $delta > 0 ? $owed + max(0, $delta - (int) $parent->$column) : max(0, $owed + $delta);
                    $parentValues[$column] = max(0, (int) $parent->$column - $delta - ($delta < 0 ? min($owed, -$delta) : 0));
                }
            }
            $delta = $childValues['allocation_limit'] - (int) $child->allocation_limit;
            $give = $delta > 0 ? $this->take($parent, $delta) : [];
            $back = $delta < 0
                ? self::extraPorts($child)->reverse()->take(max(0, self::used($child, 'allocations') - $childValues['allocation_limit']))->values()->all()
                : [];
            DB::transaction(function () use ($parent, $child, $parentValues, $childValues, $input, $give, $back, $shortfall) {
                $this->move($give, $child);
                $this->move($back, $parent);
                DB::table('smokepane_splits')->where('server_id', $child->id)->update(['shortfall' => $shortfall]);
                $parent->forceFill($parentValues)->saveOrFail();
                $child->forceFill($childValues + ['name' => $input['name']])->saveOrFail();
            });
            $this->sync($parent);
            $this->sync($child);
        });
    }

    public function destroy(Server $parent, Server $child): void
    {
        $this->locked($parent, fn () => app(ServerDeletionService::class)->handle($child));
    }

    /** Called while a split is being deleted: hands its resources back. */
    public static function refund(Server $child): void
    {
        $parent = Server::query()->find(self::parentOf($child));
        if (!$parent) {
            return;
        }
        $values = [];
        foreach (self::RESOURCES as $column) {
            $values[$column] = (int) $child->$column;
        }
        // The split's address port goes back too, along with any extra ports it holds.
        $owed = (int) DB::table('smokepane_splits')->where('server_id', $child->id)->value('shortfall');
        $values['allocation_limit'] = max(0, $values['allocation_limit'] + 1 - $owed);
        $service = app(self::class);
        $service->move(Allocation::query()->where('server_id', $child->id)->pluck('id')->all(), $parent);
        $service->shift($parent, $values, 1);
        DB::table('smokepane_splits')->where('server_id', $child->id)->delete();
        $service->sync($parent);
    }

    private function ensure(Server $parent, string $key, int $left): void
    {
        $floor = self::floor($parent, $key);
        if ($left < $floor) {
            throw new DisplayException("Not enough $key: the main server must keep at least $floor.");
        }
    }

    private function shift(Server $server, array $values, int $sign): void
    {
        $server->refresh();
        foreach ($values as $column => $value) {
            $server->$column = (int) $server->$column + $sign * $value;
        }
        $server->saveOrFail();
    }

    private function sync(Server $server): void
    {
        try {
            app(DaemonServerRepository::class)->setServer($server)->sync();
        } catch (\Exception $exception) {
            Log::warning($exception); // The daemon reads the new limits on the next start.
        }
    }

    private function locked(Server $parent, callable $work): mixed
    {
        $lock = Cache::lock('smokepane-split-' . $parent->id, 120);
        if (!$lock->get()) {
            throw new DisplayException('Another split change is still running. Try again shortly.');
        }
        try {
            $parent->refresh();
            if (self::parentOf($parent)) {
                throw new DisplayException('A split cannot be split again.');
            }
            if (!is_null($parent->status) || !is_null($parent->transfer)) {
                throw new DisplayException('The main server is suspended, installing or transferring.');
            }

            return $work($parent);
        } finally {
            $lock->release();
        }
    }
}
