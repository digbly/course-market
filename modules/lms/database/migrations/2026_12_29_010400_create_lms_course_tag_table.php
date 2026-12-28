<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_course_tag', function (Blueprint $table) {
            $table->uuid('course_id');
            $table->uuid('tag_id')->index();

            $table->primary(['course_id', 'tag_id']);

            $table->foreign('course_id')
                ->references('id')
                ->on('lms_courses')
                ->cascadeOnDelete();

            $table->foreign('tag_id')
                ->references('id')
                ->on('lms_tags')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_course_tag');
    }
};
