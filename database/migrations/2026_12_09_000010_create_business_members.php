<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F24 Multi-user per usaha (owner + staff).
 *
 * Owner menambahkan user yang SUDAH terdaftar berdasarkan email; user
 * tersebut mendapat akses dashboard/inbox/loker milik usaha itu sebagai
 * staff (tidak bisa: hapus loker, kelola staf, pembayaran, pengaturan).
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_members', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_profile_id')->constrained('business_profiles')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('role', 10)->default('staff'); // owner/staff
            $table->timestamp('accepted_at')->nullable();
            $table->timestamps();

            $table->unique(['business_profile_id', 'user_id'], 'members_biz_user_unique');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('business_members');
    }
};
