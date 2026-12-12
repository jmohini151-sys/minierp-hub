<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;
use App\Enums\WebhookStatus;

return new class extends Migration
{
    /**
     * Run the migrations.
     */
    public function up(): void
    {
        Schema::create('webhook_logs', function (Blueprint $table) {
            $table->id();
            // Shopify sends a unique X-Shopify-Webhook-Id header per delivery for idempotency
            $table->string('webhook_id', 100)->unique();
            $table->string('topic', 100);
            $table->string('shop_domain');
            $table->string('payload_hash', 64);
            $table->string('status', 30)->default(WebhookStatus::RECEIVED->value);
            $table->unsignedTinyInteger('attempts')->default(0);
            $table->json('headers')->nullable();
            $table->json('payload');
            $table->text('error_message')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->index(['topic', 'status']);
        });
    }

    /**
     * Reverse the migrations.
     */
    public function down(): void
    {
        Schema::dropIfExists('webhook_logs');
    }
};
