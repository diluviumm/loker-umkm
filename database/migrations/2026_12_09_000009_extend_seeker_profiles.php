<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F18 Profil pelamar lebih kaya + F26 talent pool.
 *
 * job_search_visible = opt-in eksplisit pelamar untuk bisa ditemukan
 * employer di halaman "Cari Kandidat" (default false — privasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('seeker_profiles', function (Blueprint $table) {
            $table->string('pendidikan', 20)->nullable();
            $table->unsignedTinyInteger('pengalaman_tahun')->nullable();
            $table->unsignedBigInteger('expected_salary')->nullable();
            $table->string('availability', 20)->nullable(); // segera/1_minggu/1_bulan/fleksibel
            $table->string('portfolio_url')->nullable();
            $table->text('bio')->nullable();
            $table->string('photo_path')->nullable();
            $table->boolean('job_search_visible')->default(false);
        });
    }

    public function down(): void
    {
        Schema::table('seeker_profiles', function (Blueprint $table) {
            $table->dropColumn([
                'pendidikan', 'pengalaman_tahun', 'expected_salary', 'availability',
                'portfolio_url', 'bio', 'photo_path', 'job_search_visible',
            ]);
        });
    }
};
