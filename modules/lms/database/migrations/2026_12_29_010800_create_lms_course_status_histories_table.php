<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_course_status_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('course_id')->index();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->uuid('actor_id')->nullable()->index();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('course_id')
                ->references('id')
                ->on('lms_courses')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_course_status_histories');
    }
};
