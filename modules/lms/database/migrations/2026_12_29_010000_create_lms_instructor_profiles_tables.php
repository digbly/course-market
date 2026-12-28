<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_instructor_profiles', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->unique();
            $table->string('slug')->unique();
            $table->string('display_name');
            $table->string('headline')->nullable();
            $table->text('bio')->nullable();
            $table->text('expertise')->nullable();
            $table->uuid('avatar_media_id')->nullable();
            $table->uuid('cover_media_id')->nullable();
            $table->json('social_links')->nullable();
            $table->text('payment_details')->nullable();
            $table->string('status', 30)->default('draft')->index();
            $table->boolean('is_organization')->default(false);
            $table->string('organization_name')->nullable();
            $table->text('review_notes')->nullable();
            $table->timestamp('submitted_at')->nullable();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('approved_at')->nullable();
            $table->decimal('commission_rate', 5, 2)->nullable();
            $table->decimal('rating_avg', 3, 2)->default(0);
            $table->unsignedInteger('rating_count')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_instructor_profile_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('instructor_profile_id')->index();
            $table->uuid('actor_id')->nullable()->index();
            $table->json('changes')->nullable();
            $table->text('note')->nullable();
            $table->timestamps();

            $table->foreign('instructor_profile_id')
                ->references('id')
                ->on('lms_instructor_profiles')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_instructor_profile_histories');
        Schema::dropIfExists('lms_instructor_profiles');
    }
};
