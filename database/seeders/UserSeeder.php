<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Hash;
use App\Models\User;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        $users = [
            [
                'name' => 'Alice Johnson',
                'email' => 'alice@example.com',
                'password' => Hash::make('quickblox1'),
                'qb_password' => 'quickblox1',
            ],
            [
                'name' => 'Bob Smith',
                'email' => 'bob@example.com',
                'password' => Hash::make('quickblox1'),
                'qb_password' => 'quickblox1',
            ],
            [
                'name' => 'Charlie Brown',
                'email' => 'charlie@example.com',
                'password' => Hash::make('quickblox1'),
                'qb_password' => 'quickblox1',
            ],
            [
                'name' => 'Diana Prince',
                'email' => 'diana@example.com',
                'password' => Hash::make('quickblox1'),
                'qb_password' => 'quickblox1',
            ],
        ];

        foreach ($users as $userData) {
            User::create($userData);
        }
    }
}