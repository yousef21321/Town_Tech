<?php

namespace App\Http\Controllers;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Support\Money;
use App\Support\Presenter;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MainCategoryController extends Controller
{
    public function index(): JsonResponse
    {
        $categories = MainCategory::where('is_active', true)
            ->whereHas('products', fn ($q) => $q->published())
            ->withCount(['products as products_count' => fn ($q) => $q->published()])
            ->orderBy('sort_order')->orderBy('id')
            ->get()
            ->map(fn (MainCategory $c) => Presenter::category($c, true))
            ->values();
        return response()->json($categories);
    }

    public function show(string $slug): JsonResponse
    {
        $category = MainCategory::where('slug', $slug)->where('is_active', true)->firstOrFail();
        $productsInCategory = Product::published()->where('main_category_id', $category->id);

        $types = $category->productTypes()->where('is_active', true)->get()
            ->map(fn ($t) => Presenter::productType($t))->values()->all();

        $attributes = $category->attributes()->wherePivot('is_filterable', true)->get();
        $filters = [];
        foreach ($attributes as $attr) {
            if (! in_array($attr->data_type, ['text', 'enum', 'number', 'bool'], true)) {
                continue;
            }
            $values = ProductAttributeValue::query()
                ->join('products', 'products.id', '=', 'product_attribute_values.product_id')
                ->where('products.status', 'published')
                ->where('products.is_active', true)
                ->where('products.main_category_id', $category->id)
                ->where('product_attribute_values.attribute_id', $attr->id)
                ->select('product_attribute_values.value_text', 'product_attribute_values.value_number')
                ->distinct()
                ->get();

            $options = [];
            foreach ($values as $v) {
                $val = $attr->data_type === 'number'
                    ? ($v->value_number !== null ? rtrim(rtrim((string) $v->value_number, '0'), '.') : null)
                    : $v->value_text;
                if ($val === null || $val === '') {
                    continue;
                }
                $label = $attr->data_type === 'bool' ? ($val === '1' ? 'نعم' : 'لا') : $val.($attr->unit ? ' '.$attr->unit : '');
                $options[$val] = $label;
            }
            if ($attr->data_type === 'number') {
                uksort($options, fn ($a, $b) => (float) $a <=> (float) $b);
            } else {
                ksort($options, SORT_NATURAL | SORT_FLAG_CASE);
            }
            $optionsList = [];
            foreach ($options as $value => $label) {
                $optionsList[] = ['value' => (string) $value, 'label' => (string) $label];
            }
            $filters[] = [
                'key' => $attr->key,
                'label_ar' => $attr->label_ar,
                'label_en' => $attr->label_en,
                'data_type' => $attr->data_type,
                'unit' => $attr->unit,
                'options' => $optionsList,
            ];
        }

        $brands = Brand::whereIn('id', (clone $productsInCategory)->whereNotNull('brand_id')->select('brand_id'))
            ->where('is_active', true)->orderBy('name')->get()
            ->map(fn (Brand $b) => Presenter::brand($b))->values()->all();

        $priceMin = (clone $productsInCategory)->min('price_egp');
        $priceMax = (clone $productsInCategory)->max('price_egp');

        return response()->json(array_merge(Presenter::category($category, true), [
            'types' => $types,
            'filters' => $filters,
            'brands' => $brands,
            'price_min' => $priceMin !== null ? Money::decimal($priceMin) : null,
            'price_max' => $priceMax !== null ? Money::decimal($priceMax) : null,
        ]));
    }
}
