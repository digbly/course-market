<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_orders', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('number', 40)->unique();
            $table->uuid('user_id')->index();
            $table->string('email')->nullable();
            $table->string('status', 30)->default('pending')->index();
            $table->string('currency', 3);
            $table->decimal('exchange_rate', 20, 8)->default(1);
            $table->bigInteger('subtotal');
            $table->bigInteger('discount_total')->default(0);
            $table->bigInteger('total');
            $table->bigInteger('base_subtotal');
            $table->bigInteger('base_discount_total')->default(0);
            $table->bigInteger('base_total');
            $table->uuid('coupon_id')->nullable()->index();
            $table->string('coupon_code', 60)->nullable();
            $table->foreignUuid('payment_method_id')->nullable()->constrained('lms_payment_methods')->nullOnDelete();
            $table->json('billing')->nullable();
            $table->text('notes')->nullable();
            $table->uuid('affiliate_id')->nullable()->index();
            $table->string('affiliate_code', 60)->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->timestamp('cancelled_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'status']);
        });

        Schema::create('lms_order_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('order_id')->constrained('lms_orders')->cascadeOnDelete();
            $table->string('item_type', 30);
            $table->uuid('item_id');
            $table->string('name');
            $table->bigInteger('price');
            $table->bigInteger('base_price');
            $table->bigInteger('discount_amount')->default(0);
            $table->bigInteger('total');
            $table->uuid('instructor_id')->nullable()->index();
            $table->decimal('commission_rate', 5, 2)->default(0);
            $table->bigInteger('commission_fixed')->default(0);
            $table->bigInteger('commission_amount')->default(0);
            $table->bigInteger('instructor_earnings')->default(0);
            $table->bigInteger('platform_earnings')->default(0);
            $table->json('commission_policy')->nullable();
            $table->timestamps();

            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_order_items');
        Schema::dropIfExists('lms_orders');
    }
};
