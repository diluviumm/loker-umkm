<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F19 Review/rating employer.
 *
 * Hanya pelamar yang sudah pernah melamar di usaha itu yang bisa memberi
 * review (eligibility divalidasi di aplikasi). Satu review per orang per
 * usaha; tayang publik hanya setelah disetujui admin (moderasi).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('employer_reviews', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedTinyInteger('rating'); // 1..5
            $table->text('comment')->nullable();
            $table->string('status', 10)->default('pending'); // pending/approved/rejected
            $table->foreignId('moderated_by')->nullable()->constrained('users')->nullOnDelete();
            $table->timestamp('moderated_at')->nullable();
            $table->timestamps();

            $table->unique(['business_profile_id', 'user_id'], 'reviews_business_user_unique');
            $table->index(['business_profile_id', 'status'], 'reviews_biz_status_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('employer_reviews');
    }
};
