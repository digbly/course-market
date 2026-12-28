<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_currencies', function (Blueprint $table) {
            $table->string('code', 3)->primary();
            $table->string('name', 100);
            $table->string('symbol', 16);
            $table->unsignedTinyInteger('decimals')->default(2);
            $table->decimal('rate', 20, 8)->nullable();
            $table->boolean('is_active')->default(false);
            $table->timestamps();
        });

        Schema::create('lms_notifications', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->string('group', 40)->default('general');
            $table->string('event', 100);
            $table->string('title');
            $table->text('body')->nullable();
            $table->string('url', 2048)->nullable();
            $table->timestamp('read_at')->nullable();
            $table->timestamps();

            $table->index(['user_id', 'read_at']);
        });

        Schema::create('lms_notification_preferences', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id');
            $table->string('group', 40);
            $table->boolean('in_app')->default(true);
            $table->boolean('email')->default(true);
            $table->timestamps();

            $table->unique(['user_id', 'group']);
        });

        Schema::create('lms_audit_logs', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->nullable()->index();
            $table->string('action', 100)->index();
            $table->string('subject_type', 190)->nullable();
            $table->string('subject_id', 64)->nullable();
            $table->text('description')->nullable();
            $table->json('properties')->nullable();
            $table->string('ip', 45)->nullable();
            $table->timestamps();

            $table->index(['subject_type', 'subject_id']);
        });

        Schema::create('lms_user_preferences', function (Blueprint $table) {
            $table->id();
            $table->uuid('user_id')->unique();
            $table->string('phone', 30)->nullable();
            $table->string('locale', 5)->nullable();
            $table->string('timezone', 64)->default('UTC');
            $table->boolean('marketing_opt_out')->default(false);
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_user_preferences');
        Schema::dropIfExists('lms_audit_logs');
        Schema::dropIfExists('lms_notification_preferences');
        Schema::dropIfExists('lms_notifications');
        Schema::dropIfExists('lms_currencies');
    }
};
