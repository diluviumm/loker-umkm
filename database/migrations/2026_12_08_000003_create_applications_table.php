<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Lamaran pelamar ke loker + inbox employer (Gelombang 1 plan).
 * Satu pelamar hanya bisa melamar sekali per loker (unique).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('applications', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->constrained('job_listings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('cv_path')->nullable();
            $table->text('pesan')->nullable();
            $table->enum('status', ['menunggu', 'diproses', 'diterima', 'ditolak'])->default('menunggu');
            $table->text('catatan_employer')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamps();

            $table->unique(['job_listing_id', 'user_id'], 'applications_job_user_unique');
            $table->index(['user_id', 'status'], 'applications_user_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('applications');
    }
};
