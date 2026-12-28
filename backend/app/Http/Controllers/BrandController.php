<?php

namespace App\Http\Controllers;

use App\Models\Brand;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;

class BrandController extends Controller
{
    public function index(): JsonResponse
    {
        $brands = Brand::where('is_active', true)
            ->withCount(['products as products_count' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('name')
            ->get()
            ->map(fn (Brand $b) => Presenter::brand($b, true))
            ->values();
        return response()->json($brands);
    }

    public function show(string $slug): JsonResponse
    {
        $brand = Brand::where('slug', $slug)->where('is_active', true)
            ->withCount(['products as products_count' => fn ($q) => $q->published()])
            ->firstOrFail();
        return response()->json(Presenter::brand($brand, true));
    }
}
