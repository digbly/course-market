<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

return new class extends Migration
{
    /**
     * Configure the public site for locale-prefixed URLs so the core
     * SetLocale middleware resolves `/vi/...` to Vietnamese instead of
     * falling back to the default language.
     */
    public function up(): void
    {
        if (Schema::hasTable('languages')) {
            DB::table('languages')->insertOrIgnore([
                [
                    'code' => 'en',
                    'name' => 'English',
                    'is_default' => true,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
                [
                    'code' => 'vi',
                    'name' => 'Vietnamese',
                    'is_default' => false,
                    'created_at' => now(),
                    'updated_at' => now(),
                ],
            ]);
        }

        if (! Schema::hasTable('settings')) {
            return;
        }

        $defaults = [
            'language' => 'en',
            'multiple_language' => 'prefix',
        ];

        foreach ($defaults as $code => $value) {
            if (! DB::table('settings')->where('code', $code)->exists()) {
                DB::table('settings')->insert([
                    'code' => $code,
                    'translatable' => false,
                    'value' => $value,
                ]);
            }
        }

        Cache::forget('settings.configs');
    }

    public function down(): void
    {
        if (Schema::hasTable('settings')) {
            DB::table('settings')
                ->where('code', 'multiple_language')
                ->where('value', 'prefix')
                ->delete();
        }

        Cache::forget('settings.configs');
    }
};
