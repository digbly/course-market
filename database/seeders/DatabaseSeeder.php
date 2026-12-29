<?php

namespace Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed a test user and demo blog posts. The full Course Market demo is
     * loaded by `php artisan demo:seed`.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->call(BlogDemoSeeder::class);
    }
}
