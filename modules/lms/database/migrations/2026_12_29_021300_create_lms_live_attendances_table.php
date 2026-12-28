<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_live_attendances', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('live_session_id')->constrained('lms_live_sessions')->cascadeOnDelete();
            $table->uuid('user_id')->index();
            $table->timestamp('joined_at')->nullable();
            $table->timestamp('left_at')->nullable();
            $table->unsignedInteger('duration_seconds')->default(0);
            $table->string('status', 20)->default('registered');
            $table->uuid('adjusted_by')->nullable();
            $table->text('adjustment_note')->nullable();
            $table->timestamps();

            $table->unique(['live_session_id', 'user_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_live_attendances');
    }
};
