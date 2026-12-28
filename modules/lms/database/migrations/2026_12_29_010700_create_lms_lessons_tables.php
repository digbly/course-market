<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_lessons', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->uuid('chapter_id')->nullable()->index();
            $table->string('type', 30);
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->boolean('is_free_preview')->default(false);
            $table->boolean('is_required')->default(true);
            $table->string('unlock_type', 20)->default('immediate');
            $table->unsignedInteger('unlock_days')->nullable();
            $table->timestamp('unlock_at')->nullable();
            $table->uuid('unlock_after_lesson_id')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->uuid('media_id')->nullable()->index();
            $table->uuid('thumbnail_media_id')->nullable();
            $table->string('video_url', 2048)->nullable();
            $table->string('external_url', 2048)->nullable();
            $table->json('attachment_media_ids')->nullable();
            $table->boolean('downloadable')->default(false);
            $table->uuid('quiz_id')->nullable()->index();
            $table->uuid('assignment_id')->nullable()->index();
            $table->uuid('live_session_id')->nullable()->index();
            $table->json('settings')->nullable();
            $table->timestamps();

            $table->index(['course_id', 'position'], 'lms_lessons_course_position_index');
            $table->index(['chapter_id', 'position'], 'lms_lessons_chapter_position_index');

            $table->foreign('course_id')
                ->references('id')
                ->on('lms_courses')
                ->cascadeOnDelete();

            $table->foreign('chapter_id')
                ->references('id')
                ->on('lms_chapters')
                ->cascadeOnDelete();

            $table->foreign('media_id')
                ->references('id')
                ->on('lms_media')
                ->nullOnDelete();
        });

        Schema::create('lms_lesson_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('lesson_id')->index();
            $table->string('locale', 5)->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->longText('content')->nullable();
            $table->timestamps();

            $table->unique(['lesson_id', 'locale'], 'lms_lesson_locale_unique');

            $table->foreign('lesson_id')
                ->references('id')
                ->on('lms_lessons')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_lesson_translations');
        Schema::dropIfExists('lms_lessons');
    }
};
