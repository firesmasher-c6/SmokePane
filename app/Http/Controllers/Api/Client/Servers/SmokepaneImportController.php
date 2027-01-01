<?php

namespace Pterodactyl\Http\Controllers\Api\Client\Servers;

use phpseclib3\Net\SFTP;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Illuminate\Http\Request;
use Pterodactyl\Models\Server;
use Pterodactyl\Models\Permission;
use Pterodactyl\Exceptions\DisplayException;
use Pterodactyl\Repositories\Wings\DaemonFileRepository;
use Pterodactyl\Http\Controllers\Admin\SmokepaneController;
use Pterodactyl\Http\Controllers\Api\Client\ClientApiController;

/** Copies files from another host over SFTP. Credentials are stored, encrypted, only when the user saves a profile. */
class SmokepaneImportController extends ClientApiController
{
    private const MAX_FILE = 33554432;

    private const MAX_FILES = 5000;

    private const TABLE = 'smokepane_import_profiles';

    private function authorizeImport(Request $request, Server $server): void
    {
        abort_unless(SmokepaneController::config()['importer'], 404);
        abort_unless($request->user()->can(Permission::ACTION_FILE_CREATE, $server)
            && $request->user()->can(Permission::ACTION_FILE_UPDATE, $server), 403);
    }

    /** Passwords never leave the panel once saved. */
    public function profiles(Request $request, Server $server): array
    {
        $this->authorizeImport($request, $server);
        $profiles = DB::table(self::TABLE)->where('user_id', $request->user()->id)->orderBy('name')->get()->map(function ($row) {
            $data = json_decode(Crypt::decryptString($row->data), true);
            unset($data['password']);

            return ['id' => $row->id, 'name' => $row->name] + $data;
        });

        return ['profiles' => $profiles->all(), 'ports' => SmokepaneController::importPorts()];
    }

    public function saveProfile(Request $request, Server $server): array
    {
        $this->authorizeImport($request, $server);
        $data = $request->validate([
            'name' => 'required|string|max:60', 'host' => 'required|string|max:191',
            'port' => 'required|integer|between:1,65535', 'username' => 'required|string|max:191',
            'password' => 'required|string|max:500', 'directory' => 'nullable|string|max:500',
        ]);
        $key = ['user_id' => $request->user()->id, 'name' => $data['name']];
        unset($data['name']);
        if (!DB::table(self::TABLE)->where($key)->exists() && DB::table(self::TABLE)->where('user_id', $key['user_id'])->count() >= 20) {
            throw new DisplayException('You can save up to 20 profiles. Delete one first.');
        }
        DB::table(self::TABLE)->updateOrInsert($key, ['data' => Crypt::encryptString(json_encode($data))]);

        return ['id' => DB::table(self::TABLE)->where($key)->value('id')];
    }

    public function deleteProfile(Request $request, Server $server, string $profile): array
    {
        $this->authorizeImport($request, $server);
        DB::table(self::TABLE)->where('user_id', $request->user()->id)->where('id', (int) $profile)->delete();

        return [];
    }

    private function connect(Request $request, Server $server): SFTP
    {
        $this->authorizeImport($request, $server);
        if ($request->filled('profile')) {
            $row = DB::table(self::TABLE)->where('user_id', $request->user()->id)->where('id', (int) $request->input('profile'))->first();
            abort_unless($row, 404);
            $saved = json_decode(Crypt::decryptString($row->data), true);
            unset($saved['directory']);
            $request->merge($saved);
        }
        $data = $request->validate([
            'host' => 'required|string|max:191', 'port' => 'required|integer|between:1,65535',
            'username' => 'required|string|max:191', 'password' => 'required|string|max:500',
        ]);
        // Connect to the checked address, so the panel cannot be pointed at its own network.
        $ports = SmokepaneController::importPorts();
        if (!in_array((int) $data['port'], $ports, true)) {
            throw new DisplayException('Use a supported SFTP port: ' . implode(', ', $ports) . '.');
        }
        $ip = gethostbyname($data['host']);
        // 100.64.0.0/10 is shared address space, which the filter lets through.
        $shared = filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_IPV4) && (ip2long($ip) & 0xFFC00000) === ip2long('100.64.0.0');
        if ($shared || !filter_var($ip, FILTER_VALIDATE_IP, FILTER_FLAG_NO_PRIV_RANGE | FILTER_FLAG_NO_RES_RANGE)) {
            throw new DisplayException('That host cannot be used. Enter a public SFTP address.');
        }
        try {
            $sftp = new SFTP($ip, (int) $data['port'], 15);
            $ok = $sftp->login($data['username'], $data['password']);
        } catch (\Throwable $e) {
            throw new DisplayException('Could not connect. Check the host and port.');
        }
        if (!$ok) {
            throw new DisplayException('The username or password was refused.');
        }

        return $sftp;
    }

    private static function safe(string $path): bool
    {
        return !in_array('..', explode('/', $path), true) && !str_contains($path, "\0") && !str_contains($path, '\\');
    }

    public function scan(Request $request, Server $server): array
    {
        $sftp = $this->connect($request, $server);
        $root = rtrim((string) $request->input('directory', ''), '/') ?: '.';
        $files = [];
        $queue = [''];
        $until = time() + 25;
        while ($queue) {
            $dir = array_shift($queue);
            $list = $sftp->rawlist($dir === '' ? $root : "$root/$dir");
            if ($list === false) {
                throw new DisplayException('Could not read that folder.');
            }
            foreach ($list as $name => $info) {
                $path = ltrim("$dir/$name", '/');
                if ($name === '.' || $name === '..' || !self::safe($path)) {
                    continue;
                }
                if (($info['type'] ?? 0) === 2) {
                    $queue[] = $path;
                } elseif (($info['type'] ?? 0) === 1) {
                    $files[] = ['path' => $path, 'size' => (int) ($info['size'] ?? 0)];
                }
            }
            if (count($files) > self::MAX_FILES || time() > $until) {
                throw new DisplayException('That folder is too large. Import a smaller folder, or use an archive link.');
            }
        }

        return ['files' => $files, 'max' => self::MAX_FILE];
    }

    public function copy(Request $request, Server $server, DaemonFileRepository $repository): array
    {
        $sftp = $this->connect($request, $server);
        $data = $request->validate(['files' => 'required|array|max:20', 'files.*' => 'required|string|max:1000']);
        $root = rtrim((string) $request->input('directory', ''), '/') ?: '.';
        $repository->setServer($server);
        $failed = [];
        foreach ($data['files'] as $path) {
            try {
                if (!self::safe($path) || ($size = $sftp->filesize("$root/$path")) === false || $size > self::MAX_FILE) {
                    throw new \RuntimeException('Refused');
                }
                if (\Pterodactyl\Services\Smokepane\DotEnv::clean($path) === '.env' && !$request->user()->can(Permission::ACTION_STARTUP_UPDATE, $server)) {
                    throw new \RuntimeException('Saving /.env needs the startup update permission');
                }
                // The reported size is the remote server's claim, so the read itself is capped too.
                $content = $sftp->get("$root/$path", false, 0, self::MAX_FILE + 1);
                if ($content === false || strlen($content) > self::MAX_FILE) {
                    throw new \RuntimeException('Unreadable');
                }
                $repository->putContent('/' . ltrim($path, '/'), $content);
            } catch (\Throwable $e) {
                report($e);
                $failed[] = $path;
            }
        }

        return ['failed' => $failed];
    }
}
