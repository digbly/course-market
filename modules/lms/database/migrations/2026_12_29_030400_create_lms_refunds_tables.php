<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_refunds', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('order_id')->index();
            $table->uuid('user_id')->index();
            $table->bigInteger('amount');
            $table->bigInteger('base_amount');
            $table->string('currency', 3);
            $table->text('reason');
            $table->string('status', 30)->default('requested')->index();
            $table->string('gateway_refund_id', 190)->nullable();
            $table->text('notes')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->uuid('processed_by')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('completed_at')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_refund_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('refund_id')->constrained('lms_refunds')->cascadeOnDelete();
            $table->uuid('order_item_id')->index();
            $table->bigInteger('amount');
            $table->bigInteger('base_amount');
            $table->timestamps();
        });

        Schema::create('lms_refund_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('refund_id')->constrained('lms_refunds')->cascadeOnDelete();
            $table->uuid('actor_id')->nullable()->index();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_refund_histories');
        Schema::dropIfExists('lms_refund_items');
        Schema::dropIfExists('lms_refunds');
    }
};
