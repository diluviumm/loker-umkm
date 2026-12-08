<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Batch keamanan (F4 2FA admin + F5 audit log).
 *
 * - users.totp_secret / totp_confirmed_at / backup_codes: 2FA TOTP untuk admin.
 * - admin_audit_logs: jejak semua aksi sensitif admin (approve/reject/toggle/
 *   delete/verify/KYC/pengaturan/invoice/ulasan/laporan).
 */
return new class extends Migration
{
    public function up(): void
    {
        if (! Schema::hasColumn('users', 'totp_secret')) {
            Schema::table('users', function (Blueprint $table) {
                $table->text('totp_secret')->nullable();
                $table->timestamp('totp_confirmed_at')->nullable();
                $table->text('backup_codes')->nullable();
            });
        }

        Schema::create('admin_audit_logs', function (Blueprint $table) {
            $table->id();
            $table->foreignId('admin_id')->nullable()->constrained('users')->nullOnDelete();
            $table->string('action', 64);
            $table->string('subject_type', 64)->nullable();
            $table->unsignedBigInteger('subject_id')->nullable();
            $table->json('meta')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['action', 'created_at'], 'audit_action_created_idx');
            $table->index('admin_id', 'audit_admin_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('admin_audit_logs');

        if (Schema::hasColumn('users', 'totp_secret')) {
            Schema::table('users', function (Blueprint $table) {
                $table->dropColumn(['totp_secret', 'totp_confirmed_at', 'backup_codes']);
            });
        }
    }
};
