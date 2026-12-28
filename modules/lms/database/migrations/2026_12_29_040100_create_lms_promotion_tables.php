<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_promotions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('name');
            $table->string('slug', 190)->unique();
            $table->text('description')->nullable();
            $table->string('type', 10);
            $table->bigInteger('value');
            $table->timestamp('starts_at');
            $table->timestamp('ends_at')->nullable();
            $table->boolean('is_active')->default(true);
            $table->uuid('banner_media_id')->nullable();
            $table->longText('content')->nullable();
            $table->string('applies_to', 20)->default('all');
            $table->integer('priority')->default(0);
            $table->unsignedInteger('views_count')->default(0);
            $table->unsignedInteger('conversions_count')->default(0);
            $table->timestamps();

            $table->index(['is_active', 'starts_at', 'ends_at']);
        });

        Schema::create('lms_promotion_courses', function (Blueprint $table) {
            $table->uuid('promotion_id');
            $table->uuid('course_id');

            $table->primary(['promotion_id', 'course_id']);
            $table->foreign('promotion_id')->references('id')->on('lms_promotions')->cascadeOnDelete();
            $table->index('course_id');
        });

        Schema::create('lms_promotion_categories', function (Blueprint $table) {
            $table->uuid('promotion_id');
            $table->uuid('category_id');

            $table->primary(['promotion_id', 'category_id']);
            $table->foreign('promotion_id')->references('id')->on('lms_promotions')->cascadeOnDelete();
            $table->index('category_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_promotion_categories');
        Schema::dropIfExists('lms_promotion_courses');
        Schema::dropIfExists('lms_promotions');
    }
};
