<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F12 GPS/geo + F14 filter lengkap + F25 draft.
 *
 * Kolom baru di job_listings semuanya nullable/default sehingga data lama
 * tetap valid. Koordinat diambil dari pin peta (Leaflet/OSM) — bukan
 * geolocation pelamar (privasi: jarak hanya dihitung saat user meminta).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable();
            $table->decimal('longitude', 10, 7)->nullable();
            $table->string('tipe_kerja', 10)->default('Onsite');   // Onsite/Hybrid/Remote
            $table->string('pendidikan', 20)->nullable();          // Tidak Ada/SMP/SMK/D1/D2/S1/S2/S3
            $table->string('pengalaman', 20)->nullable();          // Tidak Perlu/<1 Tahun/1-3 Tahun/>3 Tahun
            $table->unsignedBigInteger('salary_min')->nullable();  // IDR, untuk filter gaji
            $table->unsignedBigInteger('salary_max')->nullable();
            $table->foreignId('business_profile_id')->nullable()->constrained('business_profiles')->nullOnDelete();
            $table->boolean('is_draft')->default(false);
        });

        Schema::table('job_listings', function (Blueprint $table) {
            $table->index('tipe_kerja', 'job_listings_tipe_kerja_idx');
            $table->index(['salary_min', 'salary_max'], 'job_listings_salary_idx');
            $table->index(['is_draft', 'status'], 'job_listings_draft_status_idx');
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropIndex('job_listings_tipe_kerja_idx');
            $table->dropIndex('job_listings_salary_idx');
            $table->dropIndex('job_listings_draft_status_idx');
            $table->dropColumn([
                'latitude', 'longitude', 'tipe_kerja', 'pendidikan', 'pengalaman',
                'salary_min', 'salary_max', 'business_profile_id', 'is_draft',
            ]);
        });
    }
};
