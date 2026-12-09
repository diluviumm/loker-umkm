<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B2 (feedback 3 pandangan, 9 Des 2026): penanda "sudah pernah diingatkan"
     * untuk loker yang akan kedaluwarsa — perintah loker:remind-expiry
     * mengirim notifikasi H-3 tepat sekali per loker.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('job_listings', 'expiry_notified_at')) {
            Schema::table('job_listings', function (Blueprint $table) {
                $table->timestamp('expiry_notified_at')->nullable();
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('job_listings', 'expiry_notified_at')) {
            Schema::table('job_listings', function (Blueprint $table) {
                $table->dropColumn('expiry_notified_at');
            });
        }
    }
};
