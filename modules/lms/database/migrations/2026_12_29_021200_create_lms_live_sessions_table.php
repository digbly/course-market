<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_live_sessions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->uuid('lesson_id')->nullable()->index();
            $table->uuid('instructor_id')->index();
            $table->string('title');
            $table->text('description')->nullable();
            $table->string('provider', 30)->nullable();
            $table->string('join_url', 2048)->nullable();
            $table->string('recording_url', 2048)->nullable();
            $table->timestamp('starts_at');
            $table->timestamp('ends_at');
            $table->unsignedInteger('join_opens_minutes')->default(15);
            $table->unsignedInteger('attendance_threshold_percent')->default(70);
            $table->string('status', 20)->default('scheduled')->index();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_live_sessions');
    }
};
