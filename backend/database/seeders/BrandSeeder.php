<?php

namespace Database\Seeders;

use App\Models\Brand;
use Illuminate\Database\Seeder;

class BrandSeeder extends Seeder
{
    public const BRANDS = [
        ['name' => 'AMD', 'slug' => 'amd', 'accent' => '#ed1c24'],
        ['name' => 'Intel', 'slug' => 'intel', 'accent' => '#0068b5'],
        ['name' => 'MSI', 'slug' => 'msi', 'accent' => '#ff0000'],
        ['name' => 'ASUS', 'slug' => 'asus', 'accent' => '#00539b'],
        ['name' => 'Gigabyte', 'slug' => 'gigabyte', 'accent' => '#f58220'],
        ['name' => 'Corsair', 'slug' => 'corsair', 'accent' => '#f0b310'],
        ['name' => 'Kingston', 'slug' => 'kingston', 'accent' => '#d71920'],
        ['name' => 'Samsung', 'slug' => 'samsung', 'accent' => '#1428a0'],
        ['name' => 'Cooler Master', 'slug' => 'cooler-master', 'accent' => '#7a2ea5'],
        ['name' => 'DeepCool', 'slug' => 'deepcool', 'accent' => '#1c7ed6'],
        ['name' => 'Logitech', 'slug' => 'logitech', 'accent' => '#00b8fc'],
        ['name' => 'TP-Link', 'slug' => 'tp-link', 'accent' => '#4acbd6'],
    ];

    public function run(): void
    {
        foreach (self::BRANDS as $i => $b) {
            Brand::updateOrCreate(
                ['slug' => $b['slug']],
                [
                    'name' => $b['name'],
                    'logo_url' => null,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
