<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class RestoreDatabase extends Command
{
    protected $signature = 'sipat:restore
                            {file : Path ke file .sql hasil backup}
                            {--connection= : Nama koneksi basis data (default: koneksi aktif)}
                            {--force : Lewati konfirmasi}
                            {--binary= : Path ke client mysql}';

    protected $description = 'Pulihkan basis data SIPAT dari file backup';

    public function handle(): int
    {
        $file = $this->argument('file');

        if (! File::exists($file)) {
            $this->error("File tidak ditemukan: {$file}");

            return self::FAILURE;
        }

        $koneksi = $this->option('connection') ?: config('database.default');

        $config = config("database.connections.{$koneksi}");

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('Perintah ini hanya mendukung koneksi MySQL.');

            return self::FAILURE;
        }

        if (! $this->option('force') && ! $this->confirm("Timpa basis data '{$config['database']}' dengan {$file}?")) {
            $this->info('Pemulihan dibatalkan.');

            return self::FAILURE;
        }

        $handle = fopen($file, 'r');
        $opsiKoneksi = $this->buatOpsiKoneksi($config);

        try {
            $hasil = Process::timeout(600)->input($handle)->run($this->perintahClient($config, $opsiKoneksi));
        } finally {
            fclose($handle);

            if ($opsiKoneksi !== null) {
                File::delete($opsiKoneksi);
            }
        }

        if (! $hasil->successful()) {
            $this->error('Pemulihan gagal: '.trim($hasil->errorOutput()));

            return self::FAILURE;
        }

        $this->info('Pemulihan selesai dari: '.$file);

        return self::SUCCESS;
    }

    /**
     * @param  array<string, mixed>  $config
     */
    private function buatOpsiKoneksi(array $config): ?string
    {
        if (! filled($config['password'] ?? null)) {
            return null;
        }

        $file = tempnam(storage_path('app'), 'sipat-restore-db-');

        if ($file === false) {
            return null;
        }

        $password = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $config['password']);

        File::put($file, "[client]\npassword=\"{$password}\"\n");
        @chmod($file, 0600);

        return $file;
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    private function perintahClient(array $config, ?string $opsiKoneksi = null): array
    {
        $perintah = [
            $this->option('binary') ?: ($config['client_binary'] ?? 'mysql'),
        ];

        if ($opsiKoneksi !== null) {
            $perintah[] = '--defaults-extra-file='.$opsiKoneksi;
        }

        $perintah[] = '--host='.($config['host'] ?? '127.0.0.1');
        $perintah[] = '--port='.($config['port'] ?? '3306');
        $perintah[] = '--user='.($config['username'] ?? 'root');
        $perintah[] = $config['database'];

        return $perintah;
    }
}
