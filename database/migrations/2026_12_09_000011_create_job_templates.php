<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F25 Template loker + draft.
 *
 * job_templates = salinan payload form posting (json) atas nama owner,
 * dipakai untuk prefill form ("mulai dari template"). Draft disimpan di
 * job_listings.is_draft (tidak tayang, tidak masuk antrean admin sampai
 * diajukan review).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('job_templates', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('name', 150);
            $table->json('payload');
            $table->timestamps();

            $table->index('user_id', 'templates_user_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('job_templates');
    }
};
