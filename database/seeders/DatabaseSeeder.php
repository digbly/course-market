<?php

namespace Database\Seeders;

use Digbly\Core\Auth\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database: demo blog posts, editable CMS content
     * the complete Course Market LMS demo dataset and its images.
     */
    public function run(): void
    {
        User::query()->firstOrCreate(
            ['email' => 'test@example.com'],
            ['name' => 'Test User', 'password' => 'password', 'email_verified_at' => now()]
        );

        $this->call([
            BlogDemoSeeder::class,
            LmsPublicDemoSeeder::class,
            LmsDemoSeeder::class,
            LmsDemoMediaSeeder::class,
        ]);
    }
}
