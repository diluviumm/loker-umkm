<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F23 Invoice/kuitansi premium + riwayat pembayaran.
 *
 * Invoice dibuat saat pengajuan premium dikirim (status pending) dan
 * otomatis lunas saat admin menyetujui premium. Nominal + info rekening
 * di-snapshot agar riwayat tetap akurat walau harga/rekening berubah.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('premium_invoices', function (Blueprint $table) {
            $table->id();
            $table->string('invoice_number', 32)->unique();
            $table->foreignId('job_listing_id')->constrained('job_listings')->cascadeOnDelete();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->unsignedBigInteger('amount');
            $table->string('status', 10)->default('pending'); // pending/lunas/ditolak/batal
            $table->string('proof_path')->nullable();
            $table->string('bank_info_snapshot')->nullable();
            $table->text('notes')->nullable();
            $table->timestamp('issued_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status'], 'invoices_user_status_idx');
            $table->index('job_listing_id', 'invoices_job_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('premium_invoices');
    }
};
