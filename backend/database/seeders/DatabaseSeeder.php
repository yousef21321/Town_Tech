<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    public function run(): void
    {
        $this->call([
            SettingSeeder::class,
            CategorySeeder::class,
            BrandSeeder::class,
            AttributeSeeder::class,
            ShippingRateSeeder::class,
            ProductSeeder::class,
            BuildSeeder::class,
            UserSeeder::class,
        ]);
    }
}
