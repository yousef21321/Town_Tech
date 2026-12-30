<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\MainCategory;
use App\Models\Product;
use App\Support\Arabic;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class ProductController extends Controller
{
    public function compare(Request $request): JsonResponse
    {
        $ids = $request->input('ids', []);
        $ids = is_array($ids) ? $ids : explode(',', (string) $ids);
        $ids = array_values(array_unique(array_filter(array_map('intval', $ids), fn ($id) => $id > 0)));
        if (count($ids) < 1 || count($ids) > 4) {
            return response()->json(['message' => 'Choose between one and four products.'], 422);
        }
        $products = Product::published()->whereIn('id', $ids)->with(['brand', 'mainCategory', 'productType', 'images', 'variants', 'attributeValues.attribute'])->get();
        if ($products->count() !== count($ids) || $products->pluck('main_category_id')->unique()->count() !== 1) {
            return response()->json(['message' => 'Products must be available and belong to the same category.'], 422);
        }
        $byId = $products->keyBy('id');
        return response()->json(['products' => array_map(fn ($id) => Presenter::productDetail($byId[$id]), $ids)]);
    }

    public function index(Request $request): JsonResponse
    {
        $query = Product::published()->with(['brand', 'mainCategory', 'images']);

        if ($request->filled('category')) {
            $query->whereHas('mainCategory', fn ($q) => $q->where('slug', $request->input('category')));
        }
        if ($request->filled('category_id')) {
            $query->where('main_category_id', (int) $request->input('category_id'));
        }
        if ($request->filled('product_type')) {
            $type = $request->input('product_type');
            $query->whereHas('productType', fn ($q) => $q->where(is_numeric($type) ? 'id' : 'slug', is_numeric($type) ? (int) $type : $type));
        }
        if ($request->filled('product_type_id')) {
            $query->where('product_type_id', (int) $request->input('product_type_id'));
        }
        if ($request->filled('brand')) {
            $brandsInput = $request->input('brand');
            $brandsInput = is_array($brandsInput) ? $brandsInput : explode(',', (string) $brandsInput);
            $brandsInput = array_values(array_filter(array_map('trim', $brandsInput)));
            if ($brandsInput) {
                $numeric = collect($brandsInput)->every(fn ($v) => is_numeric($v));
                $query->whereHas('brand', function ($q) use ($brandsInput, $numeric) {
                    $q->where('is_active', true);
                    $numeric ? $q->whereIn('id', $brandsInput) : $q->whereIn('slug', $brandsInput);
                });
            }
        }
        if ($request->filled('q')) {
            $q = Arabic::normalize((string) $request->input('q'));
            if ($q !== '') {
                $query->where('search_normalized', 'like', '%'.$q.'%');
            }
        }
        if ($request->filled('min_price')) {
            $query->where('price_egp', '>=', (float) $request->input('min_price'));
        }
        if ($request->filled('max_price')) {
            $query->where('price_egp', '<=', (float) $request->input('max_price'));
        }

        $attrs = $request->input('attrs', []);
        if (is_array($attrs) && $attrs) {
            $keys = array_keys($attrs);
            $attrModels = Attribute::whereIn('key', $keys)->get()->keyBy('key');
            foreach ($attrs as $key => $rawValues) {
                $attr = $attrModels[$key] ?? null;
                if (! $attr) {
                    continue;
                }
                $values = is_array($rawValues) ? $rawValues : explode(',', (string) $rawValues);
                $values = array_values(array_filter(array_map(fn ($v) => trim((string) $v), $values), fn ($v) => $v !== ''));
                if (! $values) {
                    continue;
                }
                $query->whereHas('attributeValues', function ($q) use ($attr, $values) {
                    $q->where('attribute_id', $attr->id);
                    $q->where(function ($inner) use ($attr, $values) {
                        foreach ($values as $value) {
                            if ($attr->data_type === 'number' && is_numeric($value)) {
                                $inner->orWhere('value_number', (float) $value);
                            } else {
                                $inner->orWhereRaw('LOWER(value_text) = ?', [mb_strtolower($value, 'UTF-8')]);
                            }
                        }
                    });
                });
            }
        }

        $sort = (string) $request->input('sort', 'newest');
        if ($sort === 'price_asc') {
            $query->orderBy('price_egp')->orderByDesc('id');
        } elseif ($sort === 'price_desc') {
            $query->orderByDesc('price_egp')->orderByDesc('id');
        } else {
            $query->orderByDesc('created_at')->orderByDesc('id');
        }

        $perPage = (int) $request->input('per_page', 12);
        $perPage = max(1, min(48, $perPage));

        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->through(fn (Product $p) => Presenter::productCard($p));

        return response()->json($paginator);
    }

    public function show(string $slug): JsonResponse
    {
        $product = Product::published()
            ->where('slug', $slug)
            ->with(['brand', 'mainCategory.attributes', 'productType', 'images', 'variants', 'attributeValues.attribute'])
            ->firstOrFail();

        return response()->json(Presenter::productDetail($product));
    }
}
