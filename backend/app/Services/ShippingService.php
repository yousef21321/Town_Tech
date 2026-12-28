<?php

namespace App\Services;

use App\Models\Setting;
use App\Models\ShippingRate;
use App\Support\Money;

class ShippingService
{
    /**
     * @return array{cost_egp: string, shipping_pending: bool, free_shipping: bool, rate: ?ShippingRate}
     */
    public function quote(string $governorate, int $subtotalPiasters): array
    {
        $rate = ShippingRate::where('governorate', $governorate)->first();

        if (! $rate || ! $rate->is_active) {
            return [
                'cost_egp' => '0.00',
                'shipping_pending' => true,
                'free_shipping' => false,
                'rate' => null,
            ];
        }

        $freeOver = $rate->free_over_egp !== null ? Money::toPiasters($rate->free_over_egp) : null;
        $globalThreshold = Money::toPiasters(Setting::get('free_shipping_threshold', '0'));

        $isFree = ($freeOver !== null && $freeOver > 0 && $subtotalPiasters >= $freeOver)
            || ($globalThreshold > 0 && $subtotalPiasters >= $globalThreshold);

        $cost = $isFree ? 0 : Money::toPiasters($rate->cost_egp);

        return [
            'cost_egp' => Money::fromPiasters($cost),
            'shipping_pending' => false,
            'free_shipping' => $isFree,
            'rate' => $rate,
        ];
    }
}
