<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Database\Schema\Blueprint;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    public function up(): void
    {
        Schema::table('lms_ledger_entries', function (Blueprint $table) {
            if (! Schema::hasColumn('lms_ledger_entries', 'released_at')) {
                $table->timestamp('released_at')->nullable()->after('available_at');
                $table->index(['bucket', 'released_at']);
            }
        });
    }

    public function down(): void
    {
        Schema::table('lms_ledger_entries', function (Blueprint $table) {
            if (Schema::hasColumn('lms_ledger_entries', 'released_at')) {
                $table->dropIndex(['bucket', 'released_at']);
                $table->dropColumn('released_at');
            }
        });
    }
};
