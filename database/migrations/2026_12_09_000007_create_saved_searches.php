<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F15 Job alerts / saved search untuk pelamar.
 *
 * filters = snapshot query beranda (q, kategori, lokasi, tipe, tipe_kerja,
 * pendidikan, pengalaman, salary_min/max). Command loker:send-alerts
 * (jadwal per jam) mencocokkan loker baru dan mengirim notifikasi
 * in-app + email (bila SMTP aktif) + WA (bila token Fonnte aktif).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('saved_searches', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('label', 100);
            $table->json('filters');
            $table->boolean('notify_email')->default(true);
            $table->boolean('notify_wa')->default(false);
            $table->timestamp('last_notified_at')->nullable();
            $table->boolean('active')->default(true);
            $table->timestamps();

            $table->index(['user_id', 'active'], 'saved_searches_user_active_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('saved_searches');
    }
};
