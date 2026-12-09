<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * B5 (feedback 3 pandangan, 9 Des 2026): star/shortlist pelamar
     * di inbox employer — kolom baru, data lama default false.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('applications', 'starred')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->boolean('starred')->default(false)->after('reviewed_at');
                $table->index('starred', 'applications_starred_idx');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('applications', 'starred')) {
            Schema::table('applications', function (Blueprint $table) {
                $table->dropIndex('applications_starred_idx');
                $table->dropColumn('starred');
            });
        }
    }
};
