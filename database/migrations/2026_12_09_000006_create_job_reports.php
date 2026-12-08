<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F16 Laporkan lowongan / penipuan.
 *
 * Bisa diajukan guest (ip dicatat, throttle ketat) maupun user terdaftar.
 * Target: loker DAN/atau usaha (minimal salah satu, divalidasi di level
 * aplikasi). Admin menindaklanjuti di /admin/laporan.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_reports', function (Blueprint $table) {
            $table->id();
            $table->foreignId('job_listing_id')->nullable()->constrained('job_listings')->cascadeOnDelete();
            $table->foreignId('business_profile_id')->nullable()->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('reason', 50);
            $table->text('details')->nullable();
            $table->string('status', 10)->default('baru'); // baru/ditinjau/ditutup/diabaikan
            $table->string('ip', 45)->nullable();
            $table->foreignId('resolved_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('resolved_at')->nullable();
            $table->timestamps();

            $table->index(['status', 'created_at'], 'reports_status_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_reports');
    }
};
