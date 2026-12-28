<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_courses', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instructor_id')->index();
            $table->uuid('category_id')->nullable()->index();
            $table->string('status', 30)->default('draft')->index();
            $table->string('level', 20)->default('all');
            $table->string('language', 5)->default('en');
            $table->uuid('thumbnail_media_id')->nullable();
            $table->uuid('cover_media_id')->nullable();
            $table->string('intro_video_url', 2048)->nullable();
            $table->unsignedBigInteger('price')->default(0);
            $table->unsignedBigInteger('compare_at_price')->nullable();
            $table->unsignedBigInteger('sale_price')->nullable();
            $table->timestamp('sale_starts_at')->nullable();
            $table->timestamp('sale_ends_at')->nullable();
            $table->unsignedInteger('duration_minutes')->default(0);
            $table->text('requirements')->nullable();
            $table->text('audience')->nullable();
            $table->json('objectives')->nullable();
            $table->json('completion_conditions')->nullable();
            $table->unsignedInteger('access_duration_days')->nullable();
            $table->boolean('is_featured')->default(false)->index();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->unsignedInteger('enrollment_count')->default(0);
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->timestamp('published_at')->nullable();
            $table->text('review_notes')->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->timestamps();

            $table->index(['status', 'published_at'], 'lms_courses_status_published_index');

            $table->foreign('category_id')
                ->references('id')
                ->on('lms_categories')
                ->nullOnDelete();
        });

        Schema::create('lms_course_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('course_id')->index();
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('short_description')->nullable();
            $table->longText('description')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->unique(['course_id', 'locale'], 'lms_course_locale_unique');
            $table->unique(['locale', 'slug'], 'lms_course_slug_unique');

            $table->foreign('course_id')
                ->references('id')
                ->on('lms_courses')
                ->cascadeOnDelete();
        });

        Schema::create('lms_course_instructors', function (Blueprint $table) {
            $table->uuid('course_id');
            $table->uuid('user_id')->index();
            $table->string('role', 20)->default('instructor');
            $table->decimal('revenue_share', 5, 2)->nullable();

            $table->primary(['course_id', 'user_id']);

            $table->foreign('course_id')
                ->references('id')
                ->on('lms_courses')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_course_instructors');
        Schema::dropIfExists('lms_course_translations');
        Schema::dropIfExists('lms_courses');
    }
};
