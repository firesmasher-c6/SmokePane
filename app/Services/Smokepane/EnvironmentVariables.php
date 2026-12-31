<?php

namespace Pterodactyl\Services\Smokepane;

use Pterodactyl\Models\Server;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Crypt;
use Pterodactyl\Services\Servers\EnvironmentService;

/** Adds the owner's own variables to what the daemon puts in the server's environment. */
class EnvironmentVariables extends EnvironmentService
{
    /** Names the panel uses, or that make a runtime load extra code. */
    public const RESERVED = '/^(SERVER_|P_SERVER_|LD_|BASH_FUNC_|NPM_CONFIG_|GIT_CONFIG)|^(STARTUP|PATH|HOME|USER|HOSTNAME|TZ|NODE_OPTIONS|NODE_PATH|JAVA_TOOL_OPTIONS|_JAVA_OPTIONS|JDK_JAVA_OPTIONS|CLASSPATH|BASH_ENV|ENV|PYTHONSTARTUP|PYTHONPATH|PYTHONHOME|PERL5OPT|PERL5LIB|RUBYOPT|RUBYLIB|DOTNET_STARTUP_HOOKS|GCONV_PATH|GLIBC_TUNABLES|LOCPATH|PROMPT_COMMAND|MAVEN_OPTS|GRADLE_OPTS|GIT_SSH|GIT_SSH_COMMAND|GIT_EXEC_PATH)$/i';

    public function handle(Server $server): array
    {
        // The panel's and egg's variables always win.
        $variables = parent::handle($server);
        foreach (self::query($server)->get(['name', 'value']) as $row) {
            if (!array_key_exists($row->name, $variables) && !preg_match(self::RESERVED, $row->name)) {
                try {
                    $variables[$row->name] = Crypt::decryptString($row->value);
                } catch (\Throwable $e) {
                    report($e);
                }
            }
        }

        return $variables;
    }

    public static function query(Server $server)
    {
        return DB::table('smokepane_env')->where('server_id', $server->id)->where('owner_id', $server->owner_id);
    }
}
