<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            // Jumlah slot untuk posisi ini; sisa slot = slots - pelamar diterima.
            $table->unsignedSmallInteger('slots')->default(1)->after('tipe_pekerjaan');
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropColumn('slots');
        });
    }
};
