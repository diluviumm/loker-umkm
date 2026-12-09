<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * F41 (keputusan Mael "F41 ya", 9 Des 2026): foto owner/wajah pemilik
     * usaha — tersimpan PRIVAT terenkripsi (DocumentVault, folder
     * private/foto-owner) + consent publik eksplisit (tampil_foto_owner)
     * untuk penyajian lewat route bergerbang /usaha/{slug}/foto-owner.
     */
    public function up(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            if (! Schema::hasColumn('business_profiles', 'foto_owner')) {
                $table->string('foto_owner')->nullable();
            }
            if (! Schema::hasColumn('business_profiles', 'tampil_foto_owner')) {
                $table->boolean('tampil_foto_owner')->default(false);
            }
        });
    }

    public function down(): void
    {
        Schema::table('business_profiles', function (Blueprint $table) {
            if (Schema::hasColumn('business_profiles', 'tampil_foto_owner')) {
                $table->dropColumn('tampil_foto_owner');
            }
            if (Schema::hasColumn('business_profiles', 'foto_owner')) {
                $table->dropColumn('foto_owner');
            }
        });
    }
};
