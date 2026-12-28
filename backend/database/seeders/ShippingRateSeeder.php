<?php

namespace Database\Seeders;

use App\Models\ShippingRate;
use Illuminate\Database\Seeder;

class ShippingRateSeeder extends Seeder
{
    public function run(): void
    {
        foreach (config('shop.governorates', []) as $g) {
            ShippingRate::updateOrCreate(
                ['governorate' => $g['governorate']],
                [
                    'region' => $g['region'],
                    'cost_egp' => 0,
                    'free_over_egp' => null,
                    // Rates start inactive at 0 EGP; the admin sets real costs and activates them.
                    'is_active' => false,
                ]
            );
        }
    }
}
