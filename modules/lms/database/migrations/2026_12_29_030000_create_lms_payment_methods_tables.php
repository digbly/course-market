<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_payment_methods', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->string('driver', 50);
            $table->text('config')->nullable();
            $table->boolean('is_active')->default(true);
            $table->unsignedInteger('position')->default(0);
            $table->timestamps();
        });

        Schema::create('lms_payment_method_translations', function (Blueprint $table) {
            $table->id();
            $table->foreignUuid('payment_method_id')->constrained('lms_payment_methods')->cascadeOnDelete();
            $table->string('locale', 5)->index();
            $table->string('name');
            $table->text('instructions')->nullable();
            $table->timestamps();

            $table->unique(['payment_method_id', 'locale']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_payment_method_translations');
        Schema::dropIfExists('lms_payment_methods');
    }
};
