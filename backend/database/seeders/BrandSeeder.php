<?php

namespace Database\Seeders;

use App\Models\Brand;
use Database\Seeders\Support\Artwork;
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
            $logo = Artwork::store('brands', $b['slug'], function ($im, $w, $h) use ($b) {
                imagefilledrectangle($im, 0, 0, $w, $h, Artwork::hex($im, '#ffffff'));
                $accent = Artwork::hex($im, $b['accent']);
                $ink = Artwork::hex($im, '#161a22');
                Artwork::roundedRect($im, 24, 44, 136, 156, 20, $accent);
                $initial = strtoupper(substr($b['name'], 0, 1));
                Artwork::text($im, 48, 80, 124, Artwork::hex($im, '#ffffff'), $initial, 'center');
                Artwork::text($im, 26, 160, 112, $ink, $b['name']);
                Artwork::roundedRect($im, 160, 126, 300, 132, 3, $accent);
            }, 400, 200);

            Brand::updateOrCreate(
                ['slug' => $b['slug']],
                [
                    'name' => $b['name'],
                    'logo_url' => $logo,
                    'is_active' => true,
                    'sort_order' => $i + 1,
                ]
            );
        }
    }
}
