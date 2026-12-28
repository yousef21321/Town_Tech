<?php

namespace App\Http\Controllers;

use App\Models\ProductType;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductTypeController extends Controller
{
    public function index(Request $request): JsonResponse
    {
        $query = ProductType::where('is_active', true)->orderBy('sort_order')->orderBy('id');
        if ($request->filled('main_category_id')) {
            $query->where('main_category_id', (int) $request->input('main_category_id'));
        }
        return response()->json($query->get()->map(fn (ProductType $t) => Presenter::productType($t))->values());
    }
}
