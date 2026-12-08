<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

/**
 * F28 Webhook keluar (integrasi ATS) + log pengiriman.
 *
 * Owner mendaftarkan URL + secret; event ditandatangani HMAC-SHA256
 * (header X-Webhook-Signature) dan dikirim via queue (driver database).
 * webhook_deliveries mencatat hasil tiap percobaan untuk observability.
 */
return new class extends Migration
{
    public function up(): void
    {
        Schema::create('business_webhooks', function (Blueprint $table) {
            $table->id();
            $table->foreignId('user_id')->constrained('users')->cascadeOnDelete();
            $table->string('url', 500);
            $table->string('secret', 64);
            $table->json('events');
            $table->boolean('active')->default(true);
            $table->timestamps();
        });

        Schema::create('webhook_deliveries', function (Blueprint $table) {
            $table->id();
            $table->foreignId('business_webhook_id')->constrained('business_webhooks')->cascadeOnDelete();
            $table->string('event', 50);
            $table->unsignedSmallInteger('response_code')->nullable();
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->text('error')->nullable();
            $table->timestamp('delivered_at')->nullable();
            $table->timestamps();

            $table->index(['business_webhook_id', 'created_at'], 'deliveries_biz_created_idx');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('webhook_deliveries');
        Schema::dropIfExists('business_webhooks');
    }
};
