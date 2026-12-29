<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\MainCategoryRequest;
use App\Http\Requests\ImageUploadRequest;
use App\Models\MainCategory;
use App\Models\ProductType;
use App\Services\ImageService;
use App\Support\Presenter;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

class MainCategoryController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function index(): JsonResponse
    {
        $cats = MainCategory::with(['attributes', 'productTypes'])
            ->withCount('products')
            ->orderBy('sort_order')->orderBy('id')->get();

        $out = $cats->map(function (MainCategory $c) {
            $data = Presenter::category($c, true);
            $data['products_count'] = $c->products_count;
            $data['attributes'] = $c->attributes->map(fn ($a) => Presenter::attribute($a))->values()->all();
            $data['product_types'] = $c->productTypes->map(fn ($t) => Presenter::productType($t))->values()->all();
            return $data;
        })->values();

        return response()->json($out);
    }

    public function store(MainCategoryRequest $request): JsonResponse
    {
        $data = $request->validated();
        $payload = [
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'slug' => ! empty($data['slug']) ? $data['slug'] : Slug::make($data['name_en'] ?? $data['name'], MainCategory::class, null, 'category'),
            'description' => $data['description'] ?? null,
            'intro_ar' => $data['intro_ar'] ?? null,
            'intro_en' => $data['intro_en'] ?? null,
            'faq_json' => $data['faq_json'] ?? [],
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
        $category = MainCategory::create($payload);
        return response()->json(Presenter::category($category), 201);
    }

    public function update(MainCategoryRequest $request, MainCategory $category): JsonResponse
    {
        $data = $request->validated();
        $payload = [
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'description' => $data['description'] ?? null,
            'intro_ar' => $data['intro_ar'] ?? null,
            'intro_en' => $data['intro_en'] ?? null,
            'faq_json' => $data['faq_json'] ?? [],
            'is_active' => (bool) ($data['is_active'] ?? $category->is_active),
            'sort_order' => (int) ($data['sort_order'] ?? $category->sort_order),
        ];
        if (! empty($data['slug']) && $data['slug'] !== $category->slug) {
            $payload['slug'] = $data['slug'];
        }
        $category->update($payload);
        return response()->json(Presenter::category($category->fresh()));
    }

    public function destroy(MainCategory $category): JsonResponse
    {
        if ($category->products()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف القسم لوجود منتجات مرتبطة به. يمكنك إيقافه بدل الحذف.'], 422);
        }
        $category->attributes()->detach();
        $category->productTypes()->delete();
        if ($category->image_url) {
            $this->images->delete($category->image_url);
        }
        $category->delete();
        return response()->json(['message' => 'تم حذف القسم.']);
    }

    public function uploadImage(ImageUploadRequest $request, MainCategory $category): JsonResponse
    {
        if ($category->image_url) {
            $this->images->delete($category->image_url);
        }
        $path = $this->images->store($request->file('image'), 'categories');
        $category->update(['image_url' => $path]);
        return response()->json(Presenter::category($category->fresh()));
    }

    public function storeType(Request $request, MainCategory $category): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], ['name.required' => 'اكتب اسم النوع الفرعي.']);

        $type = ProductType::create([
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'slug' => Slug::make(($data['name_en'] ?? '').' '.$data['name'], ProductType::class, null, 'type'),
            'main_category_id' => $category->id,
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        return response()->json(Presenter::productType($type), 201);
    }

    public function updateType(Request $request, ProductType $type): JsonResponse
    {
        $data = $request->validate([
            'name' => ['required', 'string', 'max:255'],
            'name_en' => ['nullable', 'string', 'max:255'],
            'is_active' => ['nullable', 'boolean'],
            'sort_order' => ['nullable', 'integer', 'min:0'],
        ], ['name.required' => 'اكتب اسم النوع الفرعي.']);
        $type->update([
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'is_active' => (bool) ($data['is_active'] ?? $type->is_active),
            'sort_order' => (int) ($data['sort_order'] ?? $type->sort_order),
        ]);
        return response()->json(Presenter::productType($type->fresh()));
    }

    public function destroyType(ProductType $type): JsonResponse
    {
        if ($type->products()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف النوع الفرعي لوجود منتجات مرتبطة به.'], 422);
        }
        $type->delete();
        return response()->json(['message' => 'تم حذف النوع الفرعي.']);
    }
}
