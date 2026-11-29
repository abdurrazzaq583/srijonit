<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@tuitionsheba.test'],
            [
                'name' => 'সুপার অ্যাডমিন',
                'phone' => '01700000000',
                'password' => 'admin1234',
                'role' => User::ROLE_SUPER_ADMIN,
                'credits' => 5000,
                'is_active' => true,
            ],
        );

        User::updateOrCreate(
            ['email' => 'user@tuitionsheba.test'],
            [
                'name' => 'ডেমো ইউজার',
                'phone' => '01800000000',
                'password' => 'user1234',
                'role' => User::ROLE_USER,
                'credits' => 100,
                'is_active' => true,
            ],
        );
    }
}
