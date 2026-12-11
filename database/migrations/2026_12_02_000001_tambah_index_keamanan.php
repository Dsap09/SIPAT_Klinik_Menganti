<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('ANTREAN', function (Blueprint $table) {
            $table->index(
                ['ID_Pasien', 'Tanggal_Kunjungan', 'Status'],
                'antrean_pasien_tanggal_status_index',
            );
        });

        Schema::table('AUDIT_TRAIL', function (Blueprint $table) {
            $table->index('Waktu_Akses', 'audit_trail_waktu_akses_index');
        });
    }

    public function down(): void
    {
        Schema::table('ANTREAN', function (Blueprint $table) {
            $table->dropIndex('antrean_pasien_tanggal_status_index');
        });

        Schema::table('AUDIT_TRAIL', function (Blueprint $table) {
            $table->dropIndex('audit_trail_waktu_akses_index');
        });
    }
};
