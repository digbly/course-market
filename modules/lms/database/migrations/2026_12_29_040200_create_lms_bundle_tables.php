<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_bundles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('status', 20)->default('draft')->index();
            $table->bigInteger('price');
            $table->bigInteger('compare_at_price')->nullable();
            $table->uuid('thumbnail_media_id')->nullable();
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_bundle_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('bundle_id');
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->unique(['bundle_id', 'locale']);
            $table->unique(['locale', 'slug']);
            $table->foreign('bundle_id')->references('id')->on('lms_bundles')->cascadeOnDelete();
        });

        Schema::create('lms_bundle_courses', function (Blueprint $table) {
            $table->uuid('bundle_id');
            $table->uuid('course_id');

            $table->primary(['bundle_id', 'course_id']);
            $table->foreign('bundle_id')->references('id')->on('lms_bundles')->cascadeOnDelete();
            $table->index('course_id');
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_bundle_courses');
        Schema::dropIfExists('lms_bundle_translations');
        Schema::dropIfExists('lms_bundles');
    }
};
