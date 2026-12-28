<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::create('lms_payout_requests', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->uuid('user_id')->index();
            $table->uuid('wallet_id')->index();
            $table->bigInteger('amount');
            $table->json('payout_details')->nullable();
            $table->string('status', 30)->default('requested')->index();
            $table->text('admin_note')->nullable();
            $table->timestamp('requested_at')->useCurrent();
            $table->timestamp('reviewed_at')->nullable();
            $table->timestamp('processed_at')->nullable();
            $table->timestamp('paid_at')->nullable();
            $table->uuid('reviewed_by')->nullable();
            $table->uuid('processed_by')->nullable();
            $table->timestamps();
        });

        Schema::create('lms_payout_histories', function (Blueprint $table) {
            $table->uuid('id')->primary();
            $table->foreignUuid('payout_request_id')->constrained('lms_payout_requests')->cascadeOnDelete();
            $table->uuid('actor_id')->nullable()->index();
            $table->string('from_status', 30)->nullable();
            $table->string('to_status', 30);
            $table->text('note')->nullable();
            $table->timestamps();
        });
    }

    public function down(): void
    {
        Schema::dropIfExists('lms_payout_histories');
        Schema::dropIfExists('lms_payout_requests');
    }
};
