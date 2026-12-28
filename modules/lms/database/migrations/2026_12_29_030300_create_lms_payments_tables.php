<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_payments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->nullable()->index();
            $table->uuid('subscription_id')->nullable()->index();
            $table->uuid('user_id')->nullable()->index();
            $table->foreignUuid('payment_method_id')->nullable()->constrained('lms_payment_methods')->nullOnDelete();
            $table->string('gateway', 50);
            $table->string('reference', 190)->nullable()->index();
            $table->bigInteger('amount');
            $table->string('currency', 3);
            $table->bigInteger('base_amount')->nullable();
            $table->decimal('exchange_rate', 20, 8)->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('redirect_url', 2048)->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('failed_at')->nullable();
            $table->json('metadata')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'reference']);
        });

        Schema::create('lms_payment_events', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('gateway', 50);
            $table->string('external_id', 190);
            $table->string('event_type', 100)->nullable();
            $table->json('payload')->nullable();
            $table->string('status', 30)->default('received')->index();
            $table->unsignedInteger('attempts')->default(1);
            $table->text('error')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamps();

            $table->unique(['gateway', 'external_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_payment_events');
        Schema::dropIfExists('lms_payments');
    }
};
