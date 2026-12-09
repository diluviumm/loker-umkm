<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * A6 (feedback 3 pandangan, 9 Des 2026): file portofolio pelamar
     * (di samping portfolio_url yang berupa tautan). Privat terenkripsi
     * via DocumentVault — hanya pemilik, admin, dan employer terkait.
     */
    public function up(): void
    {
        if (! Schema::hasColumn('seeker_profiles', 'portfolio_path')) {
            Schema::table('seeker_profiles', function (Blueprint $table) {
                $table->string('portfolio_path')->nullable()->after('portfolio_url');
            });
        }
    }

    public function down(): void
    {
        if (Schema::hasColumn('seeker_profiles', 'portfolio_path')) {
            Schema::table('seeker_profiles', function (Blueprint $table) {
                $table->dropColumn('portfolio_path');
            });
        }
    }
};
