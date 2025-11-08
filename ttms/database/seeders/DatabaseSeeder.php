<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Seed the application's database.
     */
    public function run(): void
    {
        // Create Admin User
        User::factory()->create([
            'name' => 'Admin User',
            'email' => 'admin@ttms.com',
            'role' => 'admin',
        ]);

        // Create Manager User
        User::factory()->create([
            'name' => 'Manager User',
            'email' => 'manager@ttms.com',
            'role' => 'manager',
        ]);

        // Create Employee User
        User::factory()->create([
            'name' => 'Employee User',
            'email' => 'employee@ttms.com',
            'role' => 'employee',
        ]);

        // Create additional test users
        User::factory(5)->create();
    }
}
