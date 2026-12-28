<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_carts', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->unique();
            $table->string('session_key', 100)->nullable()->index();
            $table->string('coupon_code', 60)->nullable();
            $table->timestamps();
        });

        Schema::create('lms_cart_items', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('cart_id')->constrained('lms_carts')->cascadeOnDelete();
            $table->string('item_type', 30);
            $table->uuid('item_id');
            $table->timestamps();

            $table->unique(['cart_id', 'item_type', 'item_id']);
            $table->index(['item_type', 'item_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_cart_items');
        Schema::dropIfExists('lms_carts');
    }
};
