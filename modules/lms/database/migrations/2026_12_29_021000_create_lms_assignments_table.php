<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_assignments', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->uuid('lesson_id')->nullable()->index();
            $table->string('title');
            $table->longText('description')->nullable();
            $table->timestamp('due_at')->nullable();
            $table->boolean('allow_text')->default(true);
            $table->boolean('allow_file')->default(true);
            $table->unsignedInteger('max_score')->default(100);
            $table->boolean('allow_resubmit')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_assignments');
    }
};
