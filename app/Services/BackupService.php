<?php

namespace App\Services;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\File;
use RuntimeException;
use Symfony\Component\Process\Process;

/**
 * MySQL backups stored outside the public directory (storage/app/private/backups) as gzip files.
 * Uses mysqldump when configured (MYSQLDUMP_PATH), otherwise a built-in PDO exporter
 * that also works on shared hosting where exec() is disabled.
 */
class BackupService
{
    public function __construct(protected AuditLogger $audit) {}

    public function directory(): string
    {
        $dir = config('mhc.backup.disk_path');
        File::ensureDirectoryExists($dir, 0750);
        $htaccess = $dir.DIRECTORY_SEPARATOR.'.htaccess';
        if (! is_file($htaccess)) {
            file_put_contents($htaccess, "Require all denied\nDeny from all\n");
        }

        return $dir;
    }

    public function create(string $trigger = 'manual'): string
    {
        $name = 'mhc-backup-'.now()->format('Y-m-d_His').'.sql.gz';
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;
        $sqlPath = substr($path, 0, -3);

        try {
            $binary = config('mhc.backup.mysqldump_path');
            if ($binary && is_file($binary) && function_exists('proc_open')) {
                $this->dumpWithBinary($binary, $sqlPath);
            } else {
                $this->dumpWithPdo($sqlPath);
            }
            $this->gzip($sqlPath, $path);
        } finally {
            if (is_file($sqlPath)) {
                @unlink($sqlPath);
            }
        }

        $this->audit->log('backup_created', 'backups', null, null, ['file' => $name, 'trigger' => $trigger, 'size' => filesize($path)]);

        return $name;
    }

    /** @return array<int,array{name:string,size:int,created:\Illuminate\Support\Carbon}> */
    public function list(): array
    {
        return collect(File::files($this->directory()))
            ->filter(fn ($f) => str_ends_with($f->getFilename(), '.sql.gz'))
            ->map(fn ($f) => ['name' => $f->getFilename(), 'size' => $f->getSize(), 'created' => \Illuminate\Support\Carbon::createFromTimestamp($f->getMTime())])
            ->sortByDesc('created')->values()->all();
    }

    /** Resolve a backup file name safely (no path traversal). */
    public function path(string $name): ?string
    {
        if (! preg_match('/^mhc-backup-[0-9_\-]+\.sql\.gz$/', $name)) {
            return null;
        }
        $path = $this->directory().DIRECTORY_SEPARATOR.$name;

        return is_file($path) ? $path : null;
    }

    public function delete(string $name): bool
    {
        $path = $this->path($name);
        if (! $path) {
            return false;
        }
        unlink($path);
        $this->audit->log('backup_deleted', 'backups', null, ['file' => $name]);

        return true;
    }

    public function prune(?int $days = null): int
    {
        $days ??= (int) config('mhc.backup.retention_days', 30);
        $removed = 0;
        foreach ($this->list() as $backup) {
            if ($backup['created']->lt(now()->subDays($days))) {
                unlink($this->directory().DIRECTORY_SEPARATOR.$backup['name']);
                $removed++;
            }
        }

        return $removed;
    }

    protected function dumpWithBinary(string $binary, string $target): void
    {
        $c = config('database.connections.'.config('database.default'));
        $process = new Process([
            $binary, '--host='.$c['host'], '--port='.$c['port'], '--user='.$c['username'],
            '--single-transaction', '--quick', '--routines', '--default-character-set=utf8mb4',
            '--result-file='.$target, $c['database'],
        ], null, ['MYSQL_PWD' => (string) $c['password']]);   // password never appears on the command line
        $process->setTimeout(600)->run();
        if (! $process->isSuccessful()) {
            throw new RuntimeException('mysqldump failed: '.trim($process->getErrorOutput()));
        }
    }

    protected function dumpWithPdo(string $target): void
    {
        $pdo = DB::connection()->getPdo();
        $fh = fopen($target, 'wb');
        fwrite($fh, "-- MAX HEALTH CARE database backup\n-- Generated: ".now()->toDateTimeString()."\n\nSET NAMES utf8mb4;\nSET FOREIGN_KEY_CHECKS=0;\n\n");
        $tables = array_map(fn ($r) => array_values((array) $r)[0], DB::select('SHOW FULL TABLES WHERE Table_type = "BASE TABLE"'));
        foreach ($tables as $table) {
            $create = (array) DB::selectOne("SHOW CREATE TABLE `{$table}`");
            fwrite($fh, "DROP TABLE IF EXISTS `{$table}`;\n".array_values($create)[1].";\n\n");
            DB::table($table)->orderByRaw('1')->chunk(500, function ($rows) use ($fh, $table, $pdo) {
                $values = [];
                foreach ($rows as $row) {
                    $values[] = '('.implode(',', array_map(fn ($v) => $v === null ? 'NULL' : $pdo->quote((string) $v), (array) $row)).')';
                }
                fwrite($fh, "INSERT INTO `{$table}` VALUES\n".implode(",\n", $values).";\n");
            });
            fwrite($fh, "\n");
        }
        fwrite($fh, "SET FOREIGN_KEY_CHECKS=1;\n");
        fclose($fh);
    }

    protected function gzip(string $source, string $target): void
    {
        $in = fopen($source, 'rb');
        $out = gzopen($target, 'wb6');
        while (! feof($in)) {
            gzwrite($out, fread($in, 1024 * 512));
        }
        fclose($in);
        gzclose($out);
    }
}
