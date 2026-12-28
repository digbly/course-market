<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_wallets', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id');
            $table->string('kind', 20)->default('instructor');
            $table->bigInteger('pending_balance')->default(0);
            $table->bigInteger('available_balance')->default(0);
            $table->bigInteger('reserved_balance')->default(0);
            $table->bigInteger('paid_balance')->default(0);
            $table->timestamps();

            $table->unique(['user_id', 'kind']);
        });

        Schema::create('lms_ledger_entries', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('wallet_id')->constrained('lms_wallets')->cascadeOnDelete();
            $table->string('type', 50);
            $table->string('bucket', 20);
            $table->bigInteger('amount');
            $table->timestamp('available_at')->nullable();
            $table->string('reference_type', 100)->nullable();
            $table->uuid('reference_id')->nullable();
            $table->text('description')->nullable();
            $table->uuid('actor_id')->nullable()->index();
            $table->timestamps();

            $table->index(['reference_type', 'reference_id']);
            $table->index(['wallet_id', 'bucket']);
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_ledger_entries');
        Schema::dropIfExists('lms_wallets');
    }
};
