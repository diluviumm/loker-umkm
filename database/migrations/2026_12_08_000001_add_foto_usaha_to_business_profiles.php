<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Plan revisi #3 — 3.1: Foto SIM diganti Foto Usaha UMKM.
 *
 * Kolom foto_usaha baru; foto_sim dibiarkan (data lama tetap, tidak
 * ditampilkan lagi di UI). File SIM lama dihapus manual setelah migrasi
 * bila pemilik setuju — lihat docs/PERBAIKAN-20261208.md.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('business_profiles', 'foto_usaha')) {
                $table->string('foto_usaha')->nullable()->after('foto_sim');
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('business_profiles', 'foto_usaha')) {
                $table->dropColumn('foto_usaha');
            }
        });
    }
};
