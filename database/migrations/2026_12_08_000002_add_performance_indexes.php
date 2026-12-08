<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * Index untuk query yang paling sering jalan (listing aktif, dashboard
 * pemilik, halaman premium, saved jobs). Tanpa mengubah struktur data.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->index(['status', 'expires_at'], 'job_listings_status_expires_idx');
            $table->index('user_id', 'job_listings_user_idx');
            $table->index('category_id', 'job_listings_category_idx');
            $table->index(['is_premium', 'premium_requested'], 'job_listings_premium_idx');
        });

        Schema::table('saved_jobs', function (Blueprint $table) {
            $table->index('job_listing_id', 'saved_jobs_job_idx');
        });

        Schema::table('otp_codes', function (Blueprint $table) {
            $table->index('expires_at', 'otp_codes_expires_idx');
        });
    }

    public function down(): void
    {
        Schema::table('job_listings', function (Blueprint $table) {
            $table->dropIndex('job_listings_status_expires_idx');
            $table->dropIndex('job_listings_user_idx');
            $table->dropIndex('job_listings_category_idx');
            $table->dropIndex('job_listings_premium_idx');
        });
        Schema::table('saved_jobs', function (Blueprint $table) {
            $table->dropIndex('saved_jobs_job_idx');
        });
        Schema::table('otp_codes', function (Blueprint $table) {
            $table->dropIndex('otp_codes_expires_idx');
        });
    }
};
