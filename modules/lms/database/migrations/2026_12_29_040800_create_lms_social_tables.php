<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_reactions', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('reactable_type');
            $table->uuid('reactable_id');
            $table->string('type', 20)->default('like');
            $table->timestamps();

            $table->unique(['user_id', 'reactable_type', 'reactable_id']);
            $table->index(['reactable_type', 'reactable_id']);
        });

        Schema::create('lms_follows', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('followable_type');
            $table->uuid('followable_id');
            $table->timestamps();

            $table->unique(['user_id', 'followable_type', 'followable_id']);
            $table->index(['followable_type', 'followable_id']);
        });

        Schema::create('lms_moderation_reports', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('reporter_id')->index();
            $table->string('reportable_type');
            $table->uuid('reportable_id');
            $table->text('reason');
            $table->string('status', 20)->default('open')->index();
            $table->uuid('resolved_by')->nullable()->index();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->index(['reportable_type', 'reportable_id']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_moderation_reports');
        Schema::dropIfExists('lms_follows');
        Schema::dropIfExists('lms_reactions');
    }
};
