<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_chapters', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_published')->default(true);
            $table->timestamps();

            $table->index(['course_id', 'position'], 'lms_chapters_course_position_index');

            $table->foreign('course_id')
                ->references('id')
                ->on('lms_courses')
                ->cascadeOnDelete();
        });

        Schema::create('lms_chapter_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('chapter_id')->index();
            $table->string('locale', 5)->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->timestamps();

            $table->unique(['chapter_id', 'locale'], 'lms_chapter_locale_unique');

            $table->foreign('chapter_id')
                ->references('id')
                ->on('lms_chapters')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_chapter_translations');
        Schema::dropIfExists('lms_chapters');
    }
};
