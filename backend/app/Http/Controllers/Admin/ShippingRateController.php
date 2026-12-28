<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BulkShippingRateRequest;
use App\Http\Requests\Admin\ShippingRateRequest;
use App\Models\ShippingRate;
use App\Support\Money;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;

class ShippingRateController extends Controller
{
    public function index(): JsonResponse
    {
        $rates = ShippingRate::orderBy('id')->get();
        $byGovernorate = $rates->keyBy('governorate');
        $rows = [];
        // Show all 27 governorates from config even if a row is missing.
        foreach (config('shop.governorates', []) as $g) {
            $rate = $byGovernorate->get($g['governorate']);
            if ($rate) {
                $rows[] = Presenter::shippingRate($rate);
            } else {
                $rows[] = [
                    'id' => null,
                    'governorate' => $g['governorate'],
                    'region' => $g['region'],
                    'cost_egp' => '0.00',
                    'free_over_egp' => null,
                    'is_active' => false,
                ];
            }
        }
        return response()->json([
            'regions' => config('shop.regions', []),
            'governorates' => config('shop.governorates', []),
            'rates' => $rows,
        ]);
    }

    public function store(ShippingRateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $rate = ShippingRate::create([
            'governorate' => $data['governorate'],
            'region' => $data['region'],
            'cost_egp' => Money::decimal($data['cost_egp']),
            'free_over_egp' => isset($data['free_over_egp']) && $data['free_over_egp'] !== '' && $data['free_over_egp'] !== null ? Money::decimal($data['free_over_egp']) : null,
            'is_active' => (bool) ($data['is_active'] ?? false),
        ]);
        return response()->json(Presenter::shippingRate($rate), 201);
    }

    public function update(ShippingRateRequest $request, ShippingRate $shippingRate): JsonResponse
    {
        $data = $request->validated();
        $shippingRate->update([
            'governorate' => $data['governorate'],
            'region' => $data['region'],
            'cost_egp' => Money::decimal($data['cost_egp']),
            'free_over_egp' => isset($data['free_over_egp']) && $data['free_over_egp'] !== '' && $data['free_over_egp'] !== null ? Money::decimal($data['free_over_egp']) : null,
            'is_active' => (bool) ($data['is_active'] ?? $shippingRate->is_active),
        ]);
        return response()->json(Presenter::shippingRate($shippingRate->fresh()));
    }

    public function destroy(ShippingRate $shippingRate): JsonResponse
    {
        $shippingRate->delete();
        return response()->json(['message' => 'تم حذف سعر الشحن.']);
    }

    public function bulkUpdate(BulkShippingRateRequest $request): JsonResponse
    {
        $data = $request->validated();
        $targets = [];
        foreach (config('shop.governorates', []) as $g) {
            if ($g['region'] === $data['region']) {
                $targets[] = $g['governorate'];
            }
        }
        $payload = [
            'cost_egp' => Money::decimal($data['cost_egp']),
            'free_over_egp' => isset($data['free_over_egp']) && $data['free_over_egp'] !== '' && $data['free_over_egp'] !== null ? Money::decimal($data['free_over_egp']) : null,
            'is_active' => (bool) ($data['is_active'] ?? true),
        ];
        $updated = 0;
        foreach ($targets as $governorate) {
            $rate = ShippingRate::firstOrNew(['governorate' => $governorate]);
            if (! $rate->exists) {
                $rate->region = $data['region'];
            }
            $rate->fill($payload);
            $rate->save();
            $updated++;
        }
        return response()->json([
            'message' => 'تم تحديث أسعار '.$updated.' محافظة في منطقة '.$data['region'].'.',
            'updated' => $updated,
        ]);
    }
}
