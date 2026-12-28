<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

class UserSeeder extends Seeder
{
    public function run(): void
    {
        User::updateOrCreate(
            ['phone' => '01000000000'],
            [
                'name' => 'مدير تاون تك',
                'email' => 'admin@towntech.test',
                'password' => 'admin1234',
                'role' => 'admin',
                'is_active' => true,
            ]
        );

        User::updateOrCreate(
            ['phone' => '01012345678'],
            [
                'name' => 'أحمد محمد',
                'email' => 'customer@towntech.test',
                'password' => 'customer1234',
                'role' => 'customer',
                'is_active' => true,
            ]
        );
    }
}
