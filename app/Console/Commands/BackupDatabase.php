<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use Illuminate\Support\Facades\File;
use Illuminate\Support\Facades\Process;

class BackupDatabase extends Command
{
    protected $signature = 'sipat:backup
                            {--connection= : Nama koneksi basis data (default: koneksi aktif)}
                            {--keep=7 : Jumlah file backup terbaru yang disimpan}
                            {--binary= : Path ke mysqldump}
                            {--encrypt : Enkripsi hasil backup (butuh OpenSSL dan SIPAT_BACKUP_PASSPHRASE)}';

    protected $description = 'Backup basis data SIPAT ke storage/app/backups';

    public function handle(): int
    {
        $koneksi = $this->option('connection') ?: config('database.default');

        $config = config("database.connections.{$koneksi}");

        if (($config['driver'] ?? null) !== 'mysql') {
            $this->error('Perintah ini hanya mendukung koneksi MySQL.');

            return self::FAILURE;
        }

        $folder = storage_path('app/backups');
        File::ensureDirectoryExists($folder);

        $file = $folder.'/sipat-'.now()->format('Ymd-His').'.sql';
        $opsiKoneksi = $this->buatOpsiKoneksi($config);

        try {
            $hasil = Process::timeout(600)->run($this->perintahDump($config, $opsiKoneksi));
        } finally {
            if ($opsiKoneksi !== null) {
                File::delete($opsiKoneksi);
            }
        }

        if (! $hasil->successful()) {
            $this->error('Backup gagal: '.trim($hasil->errorOutput()));

            return self::FAILURE;
        }

        File::put($file, $hasil->output());

        if ($this->option('encrypt') || config('sipat.backup_encrypt', false)) {
            $terenkripsi = $this->enkripsi($file);

            if ($terenkripsi === null) {
                File::delete($file);

                return self::FAILURE;
            }

            $file = $terenkripsi;
        }

        $this->info('Backup tersimpan: '.$file);

        $this->bersihkan($folder, (int) $this->option('keep'));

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

        $file = tempnam(storage_path('app'), 'sipat-db-');

        if ($file === false) {
            return null;
        }

        $password = str_replace(['\\', '"'], ['\\\\', '\\"'], (string) $config['password']);

        File::put($file, "[client]\npassword=\"{$password}\"\n");
        @chmod($file, 0600);

        return $file;
    }

    private function enkripsi(string $file): ?string
    {
        $passphrase = (string) config('sipat.backup_passphrase', '');

        if ($passphrase === '') {
            $this->error('SIPAT_BACKUP_PASSPHRASE belum diatur; backup tidak dienkripsi.');

            return null;
        }

        $hasil = Process::timeout(600)
            ->env(['SIPAT_BACKUP_PASSPHRASE' => $passphrase])
            ->run([
                (string) config('sipat.backup_openssl_binary', 'openssl'),
                'enc',
                '-aes-256-cbc',
                '-salt',
                '-pbkdf2',
                '-in',
                $file,
                '-out',
                $file.'.enc',
                '-pass',
                'env:SIPAT_BACKUP_PASSPHRASE',
            ]);

        if (! $hasil->successful()) {
            $this->error('Enkripsi backup gagal: '.trim($hasil->errorOutput()));

            return null;
        }

        File::delete($file);

        return $file.'.enc';
    }

    /**
     * @param  array<string, mixed>  $config
     * @return list<string>
     */
    private function perintahDump(array $config, ?string $opsiKoneksi = null): array
    {
        $perintah = [
            $this->option('binary') ?: ($config['dump_binary'] ?? 'mysqldump'),
        ];

        if ($opsiKoneksi !== null) {
            $perintah[] = '--defaults-extra-file='.$opsiKoneksi;
        }

        $perintah[] = '--host='.($config['host'] ?? '127.0.0.1');
        $perintah[] = '--port='.($config['port'] ?? '3306');
        $perintah[] = '--user='.($config['username'] ?? 'root');
        $perintah[] = '--single-transaction';
        $perintah[] = $config['database'];

        return $perintah;
    }

    private function bersihkan(string $folder, int $keep): void
    {
        if ($keep <= 0) {
            return;
        }

        $kedaluwarsa = collect(File::files($folder))
            ->sortByDesc(fn ($file) => $file->getMTime())
            ->slice($keep);

        foreach ($kedaluwarsa as $file) {
            File::delete($file->getPathname());
        }
    }
}
