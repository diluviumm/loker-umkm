<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F12 GPS profil usaha + F13 profil publik + F37 KYC/KYB.
 *
 * - public_slug: URL halaman profil usaha publik (unik, digenerate saat
 *   profil pertama kali disimpan; lama = null → halaman publik 404).
 * - foto_publik: salinan foto usaha untuk halaman PUBLIK ( consent eksplisit
 *   dari owner). Foto asli (foto_usaha) tetap privat di disk local.
 * - kyc_status/kyc_notes/izin_usaha_path: verifikasi usaha berjenjang.
 */
return new class extends Migration
{
    public const KYC_STATUSES = ['belum_verifikasi', 'dokumen_diterima', 'terverifikasi', 'ditolak'];

    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->decimal('latitude', 10, 7)->nullable()->after('alamat_usaha');
            $table->decimal('longitude', 10, 7)->nullable()->after('latitude');
            $table->string('public_slug', 160)->nullable()->unique()->after('user_id');
            $table->string('foto_publik')->nullable()->after('foto_usaha');
            $table->string('kyc_status', 20)->default('belum_verifikasi')->after('foto_publik');
            $table->text('kyc_notes')->nullable()->after('kyc_status');
            $table->string('izin_usaha_path')->nullable()->after('kyc_notes');
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'latitude', 'longitude', 'public_slug', 'foto_publik',
                'kyc_status', 'kyc_notes', 'izin_usaha_path',
            ]);
        });
    }
};
