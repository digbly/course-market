<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_coupons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('code', 50)->unique();
            $table->string('type', 10);
            $table->unsignedBigInteger('value');
            $table->bigInteger('min_subtotal')->default(0);
            $table->bigInteger('max_discount')->nullable();
            $table->unsignedInteger('usage_limit')->nullable();
            $table->unsignedInteger('per_user_limit')->nullable();
            $table->unsignedInteger('used_count')->default(0);
            $table->timestamp('starts_at')->nullable();
            $table->timestamp('expires_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->string('applies_to', 20)->default('all');
            $table->uuid('instructor_id')->nullable()->index();
            $table->string('discount_bearer', 20)->default('platform');
            $table->boolean('first_order_only')->default(false);
            $table->uuid('created_by')->nullable()->index();
            $table->timestamps();

            $table->index('is_active');
        });

        Schema::create('lms_coupon_courses', function (Blueprint $table) {
            $table->uuid('coupon_id');
            $table->uuid('course_id');

            $table->primary(['coupon_id', 'course_id']);
            $table->foreign('coupon_id')->references('id')->on('lms_coupons')->cascadeOnDelete();
            $table->index('course_id');
        });

        Schema::create('lms_coupon_categories', function (Blueprint $table) {
            $table->uuid('coupon_id');
            $table->uuid('category_id');

            $table->primary(['coupon_id', 'category_id']);
            $table->foreign('coupon_id')->references('id')->on('lms_coupons')->cascadeOnDelete();
            $table->index('category_id');
        });

        Schema::create('lms_coupon_usages', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('coupon_id');
            $table->uuid('user_id')->nullable()->index();
            $table->uuid('order_id')->nullable()->index();
            $table->bigInteger('discount_amount');
            $table->timestamps();

            $table->index(['coupon_id', 'user_id']);
            $table->foreign('coupon_id')->references('id')->on('lms_coupons')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_coupon_usages');
        Schema::dropIfExists('lms_coupon_categories');
        Schema::dropIfExists('lms_coupon_courses');
        Schema::dropIfExists('lms_coupons');
    }
};
