<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database with test users.
     */
    public function run(): void
    {
        // Active user — logged in today, should NOT receive a reminder
        User::factory()->create([
            'name'          => 'Active User',
            'email'         => 'active@example.com',
            'last_login_at' => now(),
        ]);

        // Borderline user — logged in exactly 6 days ago, should NOT receive a reminder
        User::factory()->create([
            'name'          => 'Borderline User',
            'email'         => 'borderline@example.com',
            'last_login_at' => now()->subDays(6),
        ]);

        // Inactive user — logged in 10 days ago, SHOULD receive a reminder
        User::factory()->create([
            'name'          => 'Inactive User A',
            'email'         => 'inactive-a@example.com',
            'last_login_at' => now()->subDays(10),
        ]);

        // Inactive user — logged in 30 days ago, SHOULD receive a reminder
        User::factory()->create([
            'name'          => 'Inactive User B',
            'email'         => 'inactive-b@example.com',
            'last_login_at' => now()->subDays(30),
        ]);

        // New user — never logged in, SHOULD receive a reminder
        User::factory()->create([
            'name'          => 'Never Logged In',
            'email'         => 'never@example.com',
            'last_login_at' => null,
        ]);

        // Already reminded today — SHOULD be skipped (no duplicate)
        User::factory()->create([
            'name'             => 'Already Reminded',
            'email'            => 'reminded@example.com',
            'last_login_at'    => now()->subDays(15),
            'last_reminded_at' => now(),
        ]);
    }
}

