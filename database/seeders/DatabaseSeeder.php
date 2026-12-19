<?php

namespace Database\Seeders;

// use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;
use App\Models\User;

class DatabaseSeeder extends Seeder
{
    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        User::factory()->create([
            'name' => 'user1',
            'email' => 'user1@example.com',
        ]);

        User::factory()->create([
            'name' => 'user2',
            'email' => 'user2@example.com',
        ]);

        User::factory()->admin()->create([
            'name' => 'user3',
            'email' => 'user3@example.com',
        ]);

        $this->call([
            AttendanceRecordsSeeder::class,
        ]);
    }
}
