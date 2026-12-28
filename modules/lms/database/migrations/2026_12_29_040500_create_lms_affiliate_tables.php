<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_affiliates', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->string('status', 20)->default('pending')->index();
            $table->string('referral_code', 50)->unique();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->unsignedInteger('cookie_days')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->text('rejection_reason')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_affiliate_clicks', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('affiliate_id')->index();
            $table->uuid('course_id')->nullable()->index();
            $table->string('landing_url', 2048)->nullable();
            $table->string('ip_hash', 64)->nullable();
            $table->text('user_agent')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_affiliate_conversions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('affiliate_id')->index();
            $table->uuid('order_id')->nullable()->index();
            $table->uuid('order_item_id')->nullable()->unique();
            $table->uuid('buyer_user_id')->nullable()->index();
            $table->decimal('commission_rate', 5, 2);
            $table->bigInteger('sale_amount');
            $table->bigInteger('base_sale_amount');
            $table->bigInteger('commission_amount');
            $table->string('status', 20)->default('pending')->index();
            $table->timestamps();

            $table->index(['affiliate_id', 'status']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_affiliate_conversions');
        Schema::dropIfExists('lms_affiliate_clicks');
        Schema::dropIfExists('lms_affiliates');
    }
};
