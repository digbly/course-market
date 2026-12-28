<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_assignment_submissions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('assignment_id')->constrained('lms_assignments')->cascadeOnDelete();
            $table->uuid('user_id')->index();
            $table->uuid('course_id')->index();
            $table->unsignedInteger('attempt_number')->default(1);
            $table->longText('text_answer')->nullable();
            $table->uuid('media_id')->nullable();
            $table->string('status', 20)->default('submitted');
            $table->decimal('score', 8, 2)->nullable();
            $table->text('feedback')->nullable();
            $table->timestamp('submitted_at');
            $table->timestamp('graded_at')->nullable();
            $table->uuid('graded_by')->nullable();
            $table->timestamps();

            $table->index(['assignment_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_assignment_submissions');
    }
};
