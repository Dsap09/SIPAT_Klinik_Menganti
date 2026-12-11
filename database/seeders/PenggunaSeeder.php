<?php

namespace Database\Seeders;

use App\Models\Pengguna;
use Illuminate\Database\Seeder;

class PenggunaSeeder extends Seeder
{
    public function run(): void
    {
        if (app()->environment('production') && Pengguna::query()->exists()) {
            $this->command?->warn('Seeder pengguna dilewati: tabel PENGGUNA sudah berisi data.');

            return;
        }

        $pengguna = [
            ['ID_Pengguna' => 'USR-01', 'Username' => 'admin', 'Password' => 'password', 'Role' => Pengguna::ROLE_ADMIN, 'Nama_Pengguna' => 'Administrator Klinik'],
            ['ID_Pengguna' => 'USR-02', 'Username' => 'petugas', 'Password' => 'password', 'Role' => Pengguna::ROLE_PETUGAS, 'Nama_Pengguna' => 'Petugas Administrasi'],
            ['ID_Pengguna' => 'USR-03', 'Username' => 'manajemen', 'Password' => 'password', 'Role' => Pengguna::ROLE_MANAJEMEN, 'Nama_Pengguna' => 'Manajemen Klinik'],
            ['ID_Pengguna' => 'USR-04', 'Username' => 'dokter', 'Password' => 'password', 'Role' => Pengguna::ROLE_DOKTER, 'Nama_Pengguna' => 'Dokter Klinik'],
        ];

        foreach ($pengguna as $data) {
            Pengguna::firstOrCreate(['ID_Pengguna' => $data['ID_Pengguna']], $data);
        }
    }
}
