<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Symfony\Component\Process\Process;
use Throwable;

class BackupDatabase extends Command
{
    protected $signature = 'database:backup';

    protected $description = 'Create a compressed, private MySQL/MariaDB logical backup';

    public function handle(): int
    {
        $defaultConnection = config('database.default');
        $connectionKey = in_array($defaultConnection, ['mysql', 'mariadb'], true) ? $defaultConnection : 'mysql';
        $connection = config("database.connections.{$connectionKey}");

        if (! $connection || empty($connection['database'])) {
            $this->error('Konfigurasi koneksi MySQL/MariaDB tidak lengkap.');

            return self::FAILURE;
        }

        $directory = (string) config('backup.directory');
        if ($this->isPublicDirectory($directory)) {
            $this->error('Direktori backup tidak boleh berada di dalam direktori publik.');

            return self::FAILURE;
        }

        File::ensureDirectoryExists($directory, 0700);
        @chmod($directory, 0700);

        $path = $directory.DIRECTORY_SEPARATOR.'uyuy-'.now()->format('Ymd-His').'.sql.gz';
        $archive = gzopen($path, 'wb6');
        if ($archive === false) {
            $this->error('File backup tidak dapat dibuat. Periksa hak akses direktori backup.');

            return self::FAILURE;
        }

        // Use a temporary 0600 defaults file instead of MYSQL_PWD (removed in MySQL 8.2+/9.0).
        $defaultsFile = $directory.DIRECTORY_SEPARATOR.'.my-'.bin2hex(random_bytes(8)).'.cnf';
        $escapedPassword = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) ($connection['password'] ?? ''));
        $defaultsContent = "[client]\n"
            .'user="'.str_replace(['\\', '"'], ['\\\\', '\\"'], (string) ($connection['username'] ?? ''))."\"\n"
            .'password="'.$escapedPassword."\"\n"
            .'host="'.str_replace(['\\', '"'], ['\\\\', '\\"'], (string) ($connection['host'] ?? '127.0.0.1'))."\"\n"
            .'port="'.(int) ($connection['port'] ?? 3306)."\"\n";

        if (file_put_contents($defaultsFile, $defaultsContent) === false) {
            gzclose($archive);
            File::delete($path);
            $this->error('File konfigurasi sementara backup tidak dapat dibuat.');

            return self::FAILURE;
        }
        @chmod($defaultsFile, 0600);

        $arguments = [
            config('backup.mysqldump'),
            '--defaults-extra-file='.$defaultsFile,
            '--single-transaction',
            '--routines',
            '--triggers',
            '--events',
            '--default-character-set=utf8mb4',
            '--databases',
            (string) $connection['database'],
        ];
        $process = new Process($arguments, base_path());
        $process->setTimeout(3600);
        $stderr = '';

        try {
            $process->run(function (string $type, string $buffer) use ($archive, &$stderr): void {
                if ($type === Process::OUT) {
                    gzwrite($archive, $buffer);
                } else {
                    $stderr .= $buffer;
                }
            });
        } catch (Throwable $exception) {
            gzclose($archive);
            File::delete($path);
            $this->error('Backup gagal dijalankan: '.$exception->getMessage());

            return self::FAILURE;
        } finally {
            if (File::exists($defaultsFile)) {
                File::delete($defaultsFile);
            }
        }

        gzclose($archive);
        if (! $process->isSuccessful() || ! File::exists($path) || File::size($path) === 0) {
            File::delete($path);
            $this->error('Backup database gagal: '.trim(substr($stderr ?: $process->getErrorOutput(), 0, 500)));

            return self::FAILURE;
        }

        @chmod($path, 0600);

        $retentionDays = max(1, (int) config('backup.retention_days', 14));
        foreach (File::files($directory) as $oldBackup) {
            $name = $oldBackup->getFilename();
            if (str_starts_with($name, 'uyuy-')
                && str_ends_with($name, '.sql.gz')
                && $oldBackup->getMTime() < now()->subDays($retentionDays)->getTimestamp()) {
                File::delete($oldBackup->getPathname());
            }
        }

        $this->info('Backup berhasil dibuat: '.$path.' ('.number_format(File::size($path)).' bytes).');

        return self::SUCCESS;
    }

    private function isPublicDirectory(string $directory): bool
    {
        $normalized = strtolower(str_replace('\\', '/', rtrim($directory, '/\\')));
        $publicPaths = [
            strtolower(str_replace('\\', '/', rtrim(public_path(), '/\\'))),
            strtolower(str_replace('\\', '/', rtrim(storage_path('app/public'), '/\\'))),
        ];

        foreach ($publicPaths as $forbidden) {
            if ($normalized === $forbidden || str_starts_with($normalized, $forbidden.'/')) {
                return true;
            }
        }

        return false;
    }
}
