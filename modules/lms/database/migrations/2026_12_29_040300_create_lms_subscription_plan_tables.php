<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_subscription_plans', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->boolean('is_active')->default(true)->index();
            $table->bigInteger('price');
            $table->string('billing_interval', 10);
            $table->unsignedInteger('interval_count')->default(1);
            $table->boolean('is_all_courses')->default(false);
            $table->boolean('community_access')->default(true);
            $table->json('features')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_subscription_plan_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('plan_id');
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['plan_id', 'locale']);
            $table->unique(['locale', 'slug']);
            $table->foreign('plan_id')->references('id')->on('lms_subscription_plans')->cascadeOnDelete();
        });

        Schema::create('lms_subscription_plan_courses', function (Blueprint $table) {
            $table->uuid('plan_id');
            $table->uuid('course_id');

            $table->primary(['plan_id', 'course_id']);
            $table->foreign('plan_id')->references('id')->on('lms_subscription_plans')->cascadeOnDelete();
            $table->index('course_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_subscription_plan_courses');
        Schema::dropIfExists('lms_subscription_plan_translations');
        Schema::dropIfExists('lms_subscription_plans');
    }
};
