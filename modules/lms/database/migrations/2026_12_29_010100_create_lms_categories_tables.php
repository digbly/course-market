<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_categories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('parent_id')->nullable()->index();
            $table->unsignedInteger('position')->default(0);
            $table->boolean('is_active')->default(true)->index();
            $table->uuid('image_media_id')->nullable();
            $table->timestamps();

            $table->foreign('parent_id')
                ->references('id')
                ->on('lms_categories')
                ->nullOnDelete();
        });

        Schema::create('lms_category_translations', function (Blueprint $table) {
            $table->id();
            $table->uuid('category_id')->index();
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->string('slug', 190);
            $table->text('description')->nullable();
            $table->string('meta_title')->nullable();
            $table->text('meta_description')->nullable();
            $table->timestamps();

            $table->unique(['category_id', 'locale'], 'lms_category_locale_unique');
            $table->unique(['locale', 'slug'], 'lms_category_slug_unique');

            $table->foreign('category_id')
                ->references('id')
                ->on('lms_categories')
                ->cascadeOnDelete();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_category_translations');
        Schema::dropIfExists('lms_categories');
    }
};
