<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('PASIEN', function (Blueprint $table) {
            $table->string('Nama_Ibu_Kandung')->nullable();
            $table->text('Alamat_Domisili')->nullable();
            $table->string('Hubungan_Penanggung_Jawab')->nullable();
            $table->string('No_Telepon_Penanggung_Jawab')->nullable();
        });

        DB::table('PASIEN')->update(['Alamat_Domisili' => DB::raw('Alamat')]);
    }

    public function down(): void
    {
        Schema::table('PASIEN', function (Blueprint $table) {
            $table->dropColumn([
                'Nama_Ibu_Kandung',
                'Alamat_Domisili',
                'Hubungan_Penanggung_Jawab',
                'No_Telepon_Penanggung_Jawab',
            ]);
        });
    }
};
