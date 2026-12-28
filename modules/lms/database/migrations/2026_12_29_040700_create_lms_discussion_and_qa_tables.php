<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_discussions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->nullable()->index();
            $table->uuid('user_id')->index();
            $table->string('title');
            $table->text('body');
            $table->boolean('is_pinned')->default(false);
            $table->boolean('is_locked')->default(false);
            $table->string('status', 20)->default('published')->index();
            $table->timestamps();

            $table->index(['course_id', 'status']);
        });

        Schema::create('lms_discussion_replies', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('discussion_id');
            $table->uuid('parent_id')->nullable()->index();
            $table->uuid('user_id')->index();
            $table->text('body');
            $table->string('status', 20)->default('published')->index();
            $table->boolean('is_instructor')->default(false);
            $table->timestamps();

            $table->index(['discussion_id', 'status']);
            $table->foreign('discussion_id')->references('id')->on('lms_discussions')->cascadeOnDelete();
        });

        Schema::create('lms_lesson_questions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->uuid('lesson_id')->index();
            $table->uuid('user_id')->index();
            $table->string('title')->nullable();
            $table->text('body');
            $table->string('status', 20)->default('published')->index();
            $table->uuid('accepted_answer_id')->nullable()->index();
            $table->timestamps();

            $table->index(['lesson_id', 'status']);
        });

        Schema::create('lms_lesson_answers', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('question_id');
            $table->uuid('user_id')->index();
            $table->text('body');
            $table->boolean('is_accepted')->default(false);
            $table->string('status', 20)->default('published')->index();
            $table->timestamps();

            $table->index(['question_id', 'status']);
            $table->foreign('question_id')->references('id')->on('lms_lesson_questions')->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_lesson_answers');
        Schema::dropIfExists('lms_lesson_questions');
        Schema::dropIfExists('lms_discussion_replies');
        Schema::dropIfExists('lms_discussions');
    }
};
