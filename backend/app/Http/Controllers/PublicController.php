<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Models\Build;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\Setting;
use App\Models\ShippingRate;
use App\Support\Money;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;

class PublicController extends Controller
{
    public function settings(): JsonResponse
    {
        $map = Setting::allMap();
        $publicKeys = [
            'store_name', 'store_name_en', 'logo_url', 'phone', 'whatsapp', 'address', 'currency',
            'free_shipping_threshold', 'minimum_order_value', 'assembly_fee_default',
            'facebook_url', 'instagram_url', 'tiktok_url', 'delivery_note', 'hero_image',
            'hero_mobile_image', 'paymob_enabled', 'low_stock_threshold',
        ];
        $out = [];
        foreach ($publicKeys as $key) {
            $out[$key] = $map[$key] ?? null;
        }
        foreach (['free_shipping_threshold', 'minimum_order_value', 'assembly_fee_default'] as $key) {
            $out[$key.'_value'] = Money::decimal($out[$key] ?? 0);
        }
        $out['max_warranty_months'] = (int) (Product::published()->max('warranty_months') ?? 0);
        $out['low_stock_threshold'] = (int) ($out['low_stock_threshold'] ?? 5);
        $out['paymob_enabled'] = ($out['paymob_enabled'] ?? '0') === '1';

        return response()->json($out);
    }

    public function home(): JsonResponse
    {
        $categories = MainCategory::where('is_active', true)
            ->whereHas('products', fn ($q) => $q->published())
            ->withCount(['products as products_count' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(fn (MainCategory $c) => Presenter::category($c, true))
            ->values()->all();

        $featuredBuilds = Build::published()
            ->where('is_featured', true)
            ->with(['items.product.images', 'items.product.brand', 'items.product.mainCategory'])
            ->orderBy('sort_order')->orderByDesc('id')
            ->limit(6)->get()
            ->map(fn (Build $b) => Presenter::buildCard($b))
            ->values()->all();

        $latest = Product::published()
            ->with(['brand', 'mainCategory', 'images'])
            ->orderByDesc('id')
            ->limit(8)->get()
            ->map(fn (Product $p) => Presenter::productCard($p))
            ->values()->all();

        $brands = Brand::where('is_active', true)
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->map(fn (Brand $b) => Presenter::brand($b))
            ->values()->all();

        $map = Setting::allMap();

        return response()->json([
            'categories' => $categories,
            'featured_builds' => $featuredBuilds,
            'latest_products' => $latest,
            'brands' => $brands,
            'hero' => [
                'image' => $map['hero_image'] ?: null,
                'image_mobile' => $map['hero_mobile_image'] ?: null,
            ],
        ]);
    }

    public function governorates(): JsonResponse
    {
        // All 27 governorates are listed for checkout; only active shipping rates expose a cost.
        $rates = ShippingRate::where('is_active', true)->get()->keyBy('governorate');
        $rows = [];
        foreach (config('shop.governorates', []) as $g) {
            /** @var ShippingRate|null $rate */
            $rate = $rates->get($g['governorate']);
            $rows[] = [
                'governorate' => $g['governorate'],
                'region' => $g['region'],
                'cost_egp' => $rate ? Money::decimal($rate->cost_egp) : null,
                'free_over_egp' => $rate && $rate->free_over_egp !== null ? Money::decimal($rate->free_over_egp) : null,
                'is_active' => (bool) $rate,
            ];
        }
        return response()->json($rows);
    }
}
