<?php

namespace Pterodactyl\Services\Smokepane;

use PDO;
use Pterodactyl\Models\Database;
use Illuminate\Contracts\Encryption\Encrypter;
use Pterodactyl\Exceptions\DisplayException;

/** Dumps and loads a server database, signed in as that database's own user. */
class DatabaseSql
{
    private const BATCH_BYTES = 524288;

    public static function connect(Database $database): PDO
    {
        try {
            return new PDO(
                sprintf('mysql:host=%s;port=%d;dbname=%s;charset=utf8mb4', $database->host->host, $database->host->port, $database->database),
                $database->username,
                app(Encrypter::class)->decrypt($database->password),
                [
                    PDO::ATTR_ERRMODE => PDO::ERRMODE_EXCEPTION,
                    PDO::ATTR_TIMEOUT => 10,
                    PDO::ATTR_STRINGIFY_FETCHES => true,
                    PDO::MYSQL_ATTR_LOCAL_INFILE => false,
                    PDO::MYSQL_ATTR_MULTI_STATEMENTS => false,
                ]
            );
        } catch (\PDOException $e) {
            report($e);
            throw new DisplayException('Could not connect to the database.');
        }
    }

    /** @param callable(string): void $write */
    public static function export(PDO $db, string $name, callable $write): void
    {
        $db->exec("SET SESSION time_zone = '+00:00', SESSION sql_quote_show_create = 1");
        $db->exec('SET SESSION TRANSACTION ISOLATION LEVEL REPEATABLE READ');
        $db->exec('START TRANSACTION WITH CONSISTENT SNAPSHOT');

        $write("-- Database: $name\n-- Exported: " . gmdate('c') . "\n\n");
        $write("SET NAMES utf8mb4;\nSET time_zone = '+00:00';\nSET FOREIGN_KEY_CHECKS = 0;\nSET UNIQUE_CHECKS = 0;\nSET SQL_MODE = 'NO_AUTO_VALUE_ON_ZERO';\n\n");

        $tables = $views = [];
        foreach ($db->query('SHOW FULL TABLES')->fetchAll(PDO::FETCH_NUM) as [$table, $type]) {
            if ($type === 'VIEW') {
                $views[] = $table;
            } else {
                $tables[] = $table;
            }
        }

        foreach ($tables as $table) {
            $id = self::id($table);
            $create = $db->query("SHOW CREATE TABLE $id")->fetch(PDO::FETCH_NUM)[1];
            $write("DROP TABLE IF EXISTS $id;\n$create;\n\n");
            self::rows($db, $id, $write);
        }

        // Views may call functions, so routines go first.
        self::programs($db, $write);
        self::views($db, $views, $write);

        $write("SET FOREIGN_KEY_CHECKS = 1;\nSET UNIQUE_CHECKS = 1;\n");
        $db->exec('COMMIT');
    }

    /** Writes each view after the views it reads from, so the file loads in one pass. */
    private static function views(PDO $db, array $views, callable $write): void
    {
        $creates = [];
        foreach ($views as $view) {
            $creates[$view] = $db->query('SHOW CREATE VIEW ' . self::id($view))->fetch(PDO::FETCH_NUM)[1];
        }
        $done = [];
        $emit = function (string $view) use (&$emit, &$done, $creates, $write): void {
            if (isset($done[$view])) {
                return;
            }
            $done[$view] = true;
            foreach (array_keys($creates) as $other) {
                if ((string) $other !== $view && str_contains($creates[$view], self::id((string) $other))) {
                    $emit((string) $other);
                }
            }
            $write('DROP VIEW IF EXISTS ' . self::id($view) . ";\n" . self::withoutDefiner($creates[$view]) . ";\n\n");
        };
        foreach ($views as $view) {
            $emit($view);
        }
    }

    private static function rows(PDO $db, string $id, callable $write): void
    {
        $columns = [];
        foreach ($db->query("SHOW COLUMNS FROM $id")->fetchAll(PDO::FETCH_ASSOC) as $column) {
            // Generated columns cannot be inserted into.
            if (!preg_match('/\b(VIRTUAL|STORED) GENERATED\b/i', $column['Extra'])) {
                $columns[self::id($column['Field'])] = strtolower($column['Type']);
            }
        }
        $list = implode(', ', array_keys($columns));
        $types = array_values($columns);

        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, false);
        $rows = $db->query("SELECT $list FROM $id");
        $head = "INSERT INTO $id ($list) VALUES\n";
        $batch = '';
        while ($row = $rows->fetch(PDO::FETCH_NUM)) {
            $values = [];
            foreach ($row as $i => $value) {
                $values[] = self::value($db, $value, $types[$i]);
            }
            $batch .= ($batch === '' ? '' : ",\n") . '(' . implode(', ', $values) . ')';
            if (strlen($batch) >= self::BATCH_BYTES) {
                $write("$head$batch;\n");
                $batch = '';
            }
        }
        $rows->closeCursor();
        $db->setAttribute(PDO::MYSQL_ATTR_USE_BUFFERED_QUERY, true);
        if ($batch !== '') {
            $write("$head$batch;\n");
        }
        $write("\n");
    }

    private static function value(PDO $db, ?string $value, string $type): string
    {
        if ($value === null) {
            return 'NULL';
        }
        if (str_starts_with($type, 'bit')) {
            return (string) $value;
        }
        if (preg_match('/blob|binary|geometry|point|linestring|polygon|collection/', $type)) {
            return $value === '' ? "''" : '0x' . bin2hex($value);
        }

        return $db->quote($value);
    }

    private static function programs(PDO $db, callable $write): void
    {
        $items = [];
        foreach ($db->query('SHOW TRIGGERS')->fetchAll(PDO::FETCH_ASSOC) as $row) {
            $items[] = ['TRIGGER', $row['Trigger'], 'SQL Original Statement'];
        }
        foreach (['PROCEDURE' => 'Create Procedure', 'FUNCTION' => 'Create Function'] as $kind => $key) {
            foreach ($db->query("SHOW $kind STATUS WHERE Db = DATABASE()")->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $items[] = [$kind, $row['Name'], $key];
            }
        }
        try {
            foreach ($db->query('SHOW EVENTS')->fetchAll(PDO::FETCH_ASSOC) as $row) {
                $items[] = ['EVENT', $row['Name'], 'Create Event'];
            }
        } catch (\PDOException) {
            // This user may not have the EVENT privilege.
        }

        foreach ($items as [$kind, $name, $key]) {
            $id = self::id($name);
            $create = $db->query("SHOW CREATE $kind $id")->fetch(PDO::FETCH_ASSOC)[$key] ?? null;
            if ($create === null) {
                $write("-- Skipped $kind $id: no permission to read it.\n");
                continue;
            }
            $write("DROP $kind IF EXISTS $id;\nDELIMITER ;;\n" . self::withoutDefiner($create) . ";;\nDELIMITER ;\n\n");
        }
    }

    /** Runs a .sql file one statement at a time and returns how many ran. */
    public static function import(PDO $db, string $path): int
    {
        $count = 0;
        foreach (self::statements($path) as $sql) {
            // The target is always this database, so dumps naming another one still load.
            if (preg_match('/^(USE\s|(CREATE|DROP)\s+(DATABASE|SCHEMA)\b)/i', $sql)) {
                continue;
            }
            try {
                $db->query(self::withoutDefiner($sql))->closeCursor();
            } catch (\PDOException $e) {
                $number = $count + 1;
                throw new DisplayException("Import stopped at statement $number; the $count before it were applied. " . mb_substr($e->getMessage(), 0, 300));
            }
            $count++;
        }

        return $count;
    }

    /** Splits a file on the current delimiter, ignoring ones inside quotes and comments. */
    private static function statements(string $path): \Generator
    {
        $file = fopen($path, 'rb');
        $delimiter = ';';
        $sql = '';
        $quote = null;
        $comment = false;
        $first = true;

        while (($line = fgets($file)) !== false) {
            if ($first) {
                $line = preg_replace('/^\xEF\xBB\xBF/', '', $line);
                $first = false;
            }
            if ($quote === null && !$comment && trim($sql) === '' && preg_match('/^\s*DELIMITER\s+(\S+)/i', $line, $m)) {
                $delimiter = $m[1];
                $sql = '';
                continue;
            }
            $length = strlen($line);
            for ($i = 0; $i < $length;) {
                if ($comment) {
                    $end = strpos($line, '*/', $i);
                    if ($end === false) {
                        break;
                    }
                    $i = $end + 2;
                    $comment = false;
                    $sql .= ' ';
                } elseif ($quote !== null) {
                    $n = strcspn($line, $quote === '`' ? '`' : $quote . '\\', $i);
                    $sql .= substr($line, $i, $n);
                    $i += $n;
                    if ($i >= $length) {
                        break;
                    }
                    if ($line[$i] === '\\') {
                        $sql .= substr($line, $i, 2);
                        $i += 2;
                    } else {
                        // A doubled quote closes and reopens, which reads the same.
                        $sql .= $quote;
                        $quote = null;
                        $i++;
                    }
                } else {
                    $n = strcspn($line, "'\"`#-/" . $delimiter[0], $i);
                    $sql .= substr($line, $i, $n);
                    $i += $n;
                    if ($i >= $length) {
                        break;
                    }
                    $char = $line[$i];
                    if (substr_compare($line, $delimiter, $i, strlen($delimiter)) === 0) {
                        if (trim($sql) !== '') {
                            yield trim($sql);
                        }
                        $sql = '';
                        $i += strlen($delimiter);
                    } elseif ($char === '#' || ($char === '-' && preg_match('/\G--(\s|$)/', $line, $x, 0, $i))) {
                        $sql .= "\n";
                        break;
                    } elseif ($char === '/' && substr($line, $i, 2) === '/*' && !in_array($line[$i + 2] ?? '', ['!', '+'], true)) {
                        $comment = true;
                        $i += 2;
                    } else {
                        if ($char === "'" || $char === '"' || $char === '`') {
                            $quote = $char;
                        }
                        $sql .= $char;
                        $i++;
                    }
                }
            }
        }
        fclose($file);
        if (trim($sql) !== '') {
            yield trim($sql);
        }
    }

    private static function withoutDefiner(string $sql): string
    {
        // Only the header of a CREATE statement, never row data.
        if (!preg_match('~^(/\*!\d*\s*)?CREATE\b~i', $sql)) {
            return $sql;
        }

        return preg_replace('/\bDEFINER\s*=\s*(`(?:[^`]|``)*`|\'[^\']*\'|\w+)(\s*@\s*(`(?:[^`]|``)*`|\'[^\']*\'|[\w.%]+))?/i', '', $sql, 1);
    }

    private static function id(string $name): string
    {
        return '`' . str_replace('`', '``', $name) . '`';
    }
}
