<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;

class AdminSeeder extends Seeder
{
    public function run(): void
    {
        User::firstOrCreate(
            ['email' => 'admin@protaper.co'],
            [
                'name' => 'Admin ProTaper',
                'password' => Hash::make('protaper2024'),
                'role' => 'admin',
            ]
        );
    }
}
