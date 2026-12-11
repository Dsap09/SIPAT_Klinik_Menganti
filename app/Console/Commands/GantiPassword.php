<?php

namespace App\Console\Commands;

use App\Models\Pengguna;
use App\Services\AuditLogger;
use Illuminate\Console\Command;

class GantiPassword extends Command
{
    protected $signature = 'sipat:ganti-password
                            {username : Username staf}
                            {--password= : Password baru; jika kosong akan diminta secara interaktif}';

    protected $description = 'Mengganti password akun staf SIPAT';

    public function handle(): int
    {
        $pengguna = Pengguna::query()->where('Username', $this->argument('username'))->first();

        if (! $pengguna) {
            $this->error('Pengguna tidak ditemukan.');

            return self::FAILURE;
        }

        $password = (string) ($this->option('password') ?: $this->secret('Password baru (minimal 12 karakter)'));

        if (mb_strlen($password) < 12) {
            $this->error('Password minimal 12 karakter.');

            return self::FAILURE;
        }

        $pengguna->Password = $password;
        $pengguna->save();

        app(AuditLogger::class)->catat('Akun', "Reset password staf: {$pengguna->Username}");

        $this->info("Password {$pengguna->Username} berhasil diubah.");

        return self::SUCCESS;
    }
}
