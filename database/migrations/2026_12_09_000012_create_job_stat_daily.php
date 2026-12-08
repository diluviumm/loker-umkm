<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F29/F30 Agregat statistik harian per loker (views/klik/lamaran).
 *
 * Counter total tetap di job_listings (views_count/clicks_count); tabel
 * ini menyimpan riwayat per hari untuk tren 30 hari + funnel. Increment
 * via upsert dari JobDetailController, JobTrackController, dan
 * ApplicationController@store.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_stat_daily', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->constrained('job_listings')->cascadeOnDelete();
            $table->date('date');
            $table->unsignedInteger('views')->default(0);
            $table->unsignedInteger('clicks')->default(0);
            $table->unsignedInteger('applications')->default(0);
            $table->timestamps();

            $table->unique(['job_listing_id', 'date'], 'job_stat_unique');
            $table->index('date', 'job_stat_date_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_stat_daily');
    }
};
