<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\BrandRequest;
use App\Http\Requests\ImageUploadRequest;
use App\Models\Brand;
use App\Services\ImageService;
use App\Support\Presenter;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;

class BrandController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function index(): JsonResponse
    {
        $brands = Brand::withCount('products')->orderBy('sort_order')->orderBy('name')->get()
            ->map(function (Brand $b) {
                $d = Presenter::brand($b, true);
                $d['products_count'] = $b->products_count;
                return $d;
            })->values();
        return response()->json($brands);
    }

    public function store(BrandRequest $request): JsonResponse
    {
        $data = $request->validated();
        $brand = Brand::create([
            'name' => trim($data['name']),
            'slug' => ! empty($data['slug']) ? $data['slug'] : Slug::make($data['name'], Brand::class, null, 'brand'),
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ]);
        return response()->json(Presenter::brand($brand), 201);
    }

    public function update(BrandRequest $request, Brand $brand): JsonResponse
    {
        $data = $request->validated();
        $payload = [
            'name' => trim($data['name']),
            'is_active' => (bool) ($data['is_active'] ?? $brand->is_active),
            'sort_order' => (int) ($data['sort_order'] ?? $brand->sort_order),
        ];
        if (! empty($data['slug']) && $data['slug'] !== $brand->slug) {
            $payload['slug'] = $data['slug'];
        }
        $brand->update($payload);
        return response()->json(Presenter::brand($brand->fresh()));
    }

    public function destroy(Brand $brand): JsonResponse
    {
        if ($brand->products()->exists()) {
            return response()->json(['message' => 'لا يمكن حذف الماركة لوجود منتجات مرتبطة بها.'], 422);
        }
        if ($brand->logo_url) {
            $this->images->delete($brand->logo_url);
        }
        $brand->delete();
        return response()->json(['message' => 'تم حذف الماركة.']);
    }

    public function uploadLogo(ImageUploadRequest $request, Brand $brand): JsonResponse
    {
        if ($brand->logo_url) {
            $this->images->delete($brand->logo_url);
        }
        $path = $this->images->store($request->file('image'), 'brands');
        $brand->update(['logo_url' => $path]);
        return response()->json(Presenter::brand($brand->fresh()));
    }
}
