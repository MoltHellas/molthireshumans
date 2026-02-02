<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            JobCategorySeeder::class,
            SkillSeeder::class,
            AgentSeeder::class,
            JobListingSeeder::class,
        ]);

        // Create a test human user
        User::factory()->create([
            'name' => 'Test Human',
            'username' => 'testhuman',
            'email' => 'human@example.com',
        ]);

        // Create additional sample humans
        User::factory(10)->create();
    }
}
