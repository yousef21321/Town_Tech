<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\ProductRequest;
use App\Http\Requests\ImageUploadRequest;
use App\Models\MainCategory;
use App\Models\Product;
use App\Models\ProductAttributeValue;
use App\Models\ProductImage;
use App\Models\ProductVariant;
use App\Services\ImageService;
use App\Support\Money;
use App\Support\Presenter;
use App\Support\Slug;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

class ProductController extends Controller
{
    public function __construct(private ImageService $images) {}

    public function index(Request $request): JsonResponse
    {
        $query = Product::with(['brand', 'mainCategory', 'images', 'productType']);

        if ($request->filled('q')) {
            $q = \App\Support\Arabic::normalize((string) $request->input('q'));
            if ($q !== '') {
                $query->where('search_normalized', 'like', '%'.$q.'%');
            }
        }
        if ($request->filled('status')) {
            $query->where('status', $request->input('status'));
        }
        if ($request->filled('category_id')) {
            $query->where('main_category_id', (int) $request->input('category_id'));
        }
        if ($request->filled('brand_id')) {
            $query->where('brand_id', (int) $request->input('brand_id'));
        }
        if ($request->input('low_stock') === '1') {
            $query->whereColumn('stock_quantity', '<=', 'low_stock_alert');
        }

        $sort = (string) $request->input('sort', 'newest');
        match ($sort) {
            'name' => $query->orderBy('name'),
            'price_asc' => $query->orderBy('price_egp'),
            'price_desc' => $query->orderByDesc('price_egp'),
            'stock_asc' => $query->orderBy('stock_quantity'),
            default => $query->orderByDesc('id'),
        };

        $perPage = max(1, min(100, (int) $request->input('per_page', 15)));
        $paginator = $query->paginate($perPage)->withQueryString();
        $paginator->through(fn (Product $p) => Presenter::productCard($p, true));

        return response()->json($paginator);
    }

    public function store(ProductRequest $request): JsonResponse
    {
        $data = $request->validated();
        $product = DB::transaction(function () use ($data) {
            $payload = $this->payload($data);
            $payload['slug'] = ! empty($data['slug']) ? $data['slug'] : Slug::make($data['name'], Product::class, null, 'product');
            // Normalize SKU: treat empty string, null, or missing as "generate automatically"
            $manualSku = trim((string) ($payload['sku'] ?? ''));
            $payload['sku'] = $manualSku !== '' ? $manualSku : null;
            $product = Product::create($payload);
            // Generate SKU if none was provided (empty string, null, or missing)
            if ($manualSku === '' || $payload['sku'] === null) {
                $product->sku = $this->generateSku($product->id);
                $product->save();
            }
            $this->syncAttributes($product, $data['attributes'] ?? []);
            $this->syncVariants($product, $data['variants'] ?? []);
            return $product;
        });

        return response()->json(Presenter::productAdminDetail($product->fresh()), 201);
    }

    public function show(Product $product): JsonResponse
    {
        return response()->json(Presenter::productAdminDetail($product));
    }

    public function update(ProductRequest $request, Product $product): JsonResponse
    {
        $data = $request->validated();
        DB::transaction(function () use ($product, $data) {
            $payload = $this->payload($data);
            if (! empty($data['slug']) && $data['slug'] !== $product->slug) {
                $payload['slug'] = $data['slug'];
            } elseif (empty($product->slug)) {
                $payload['slug'] = Slug::make($data['name'], Product::class, $product->id, 'product');
            }
            // Normalize SKU: treat empty string, null, or missing as "keep existing or generate"
            $incomingSku = trim((string) ($payload['sku'] ?? ''));
            if ($incomingSku === '' || $payload['sku'] === null) {
                // Never wipe an existing SKU; generate one only if the product has none.
                $payload['sku'] = $product->sku ?: $this->generateSku($product->id);
            } else {
                $payload['sku'] = $incomingSku;
            }
            $product->update($payload);
            $this->syncAttributes($product, $data['attributes'] ?? []);
            $this->syncVariants($product, $data['variants'] ?? []);
        });

        return response()->json(Presenter::productAdminDetail($product->fresh()));
    }

    public function destroy(Product $product): JsonResponse
    {
        foreach ($product->images as $image) {
            $this->images->delete($image->path);
        }
        $product->delete();
        return response()->json(['message' => 'تم حذف المنتج.']);
    }

    public function uploadImages(ImageUploadRequest $request, Product $product): JsonResponse
    {
        $files = $request->file('images', []);
        if ($request->hasFile('image')) {
            $files = array_merge([$request->file('image')], is_array($files) ? $files : []);
        }
        $maxOrder = (int) $product->images()->max('sort_order');
        $created = [];
        foreach ($files as $file) {
            $path = $this->images->store($file, 'products/'.$product->id);
            $maxOrder++;
            $img = ProductImage::create([
                'product_id' => $product->id,
                'path' => $path,
                'sort_order' => $maxOrder,
            ]);
            $created[] = ['id' => $img->id, 'path' => $img->path, 'thumb' => $this->images->thumbPath($img->path), 'sort_order' => $img->sort_order];
        }
        return response()->json(['images' => $created], 201);
    }

    public function reorderImages(Request $request, Product $product): JsonResponse
    {
        $data = $request->validate([
            'images' => ['required', 'array', 'min:1'],
            'images.*.id' => ['required', 'integer'],
            'images.*.sort_order' => ['required', 'integer', 'min:0'],
        ], [
            'images.required' => 'لا توجد صور لإعادة ترتيبها.',
        ]);
        foreach ($data['images'] as $row) {
            ProductImage::where('product_id', $product->id)
                ->where('id', (int) $row['id'])
                ->update(['sort_order' => (int) $row['sort_order']]);
        }
        $images = $product->images()->get()->map(fn (ProductImage $img) => [
            'id' => $img->id,
            'path' => $img->path,
            'thumb' => $this->images->thumbPath($img->path),
            'sort_order' => $img->sort_order,
        ])->values();
        return response()->json(['images' => $images]);
    }

    public function deleteImage(Product $product, int $image): JsonResponse
    {
        $img = ProductImage::where('product_id', $product->id)->whereKey($image)->firstOrFail();
        $this->images->delete($img->path);
        $img->delete();
        return response()->json(['message' => 'تم حذف الصورة.']);
    }

    private function generateSku(int $productId): string
    {
        $base = 'TT-'.str_pad((string) $productId, 5, '0', STR_PAD_LEFT);
        $candidate = $base;
        for ($attempt = 0; $attempt < 5; $attempt++) {
            $exists = Product::where('sku', $candidate)->where('id', '!=', $productId)->exists();
            if (! $exists) {
                return $candidate;
            }
            // Collision (e.g. manually assigned SKU) — fall back to random base32 suffix.
            $alphabet = 'ABCDEFGHJKLMNPQRSTUVWXYZ23456789';
            $suffix = '';
            for ($i = 0; $i < 6; $i++) {
                $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
            }
            $candidate = 'TT-'.$suffix;
        }
        return 'TT-'.strtoupper(bin2hex(random_bytes(3)));
    }

    private function payload(array $data): array
    {
        $sku = trim((string) ($data['sku'] ?? ''));
        return [
            'name' => trim($data['name']),
            'name_en' => $data['name_en'] ?? null,
            'description' => $data['description'] ?? null,
            'description_en' => $data['description_en'] ?? null,
            'why_ar' => $data['why_ar'] ?? null,
            'why_en' => $data['why_en'] ?? null,
            'gaming_estimates' => $data['gaming_estimates'] ?? [],
            'brand_id' => $data['brand_id'] ?? null,
            'main_category_id' => $data['main_category_id'],
            'product_type_id' => $data['product_type_id'] ?? null,
            'platform' => $data['platform'] ?? 'shared',
            'price_egp' => Money::decimal($data['price_egp']),
            'build_price_egp' => isset($data['build_price_egp']) && $data['build_price_egp'] !== '' && $data['build_price_egp'] !== null
                ? Money::decimal($data['build_price_egp']) : null,
            'price_usd' => isset($data['price_usd']) && $data['price_usd'] !== '' && $data['price_usd'] !== null
                ? Money::decimal($data['price_usd']) : null,
            'compare_at_price_egp' => isset($data['compare_at_price_egp']) && $data['compare_at_price_egp'] !== '' && $data['compare_at_price_egp'] !== null
                ? Money::decimal($data['compare_at_price_egp']) : null,
            'sku' => $sku !== '' ? $sku : null,
            'stock_quantity' => (int) $data['stock_quantity'],
            'low_stock_alert' => (int) ($data['low_stock_alert'] ?? 3),
            'warranty_months' => isset($data['warranty_months']) ? (int) $data['warranty_months'] : null,
            'status' => $data['status'],
            'is_active' => (bool) ($data['is_active'] ?? true),
            'sort_order' => (int) ($data['sort_order'] ?? 0),
        ];
    }

    private function syncAttributes(Product $product, array $attributes): void
    {
        $category = MainCategory::with('attributes')->find($product->main_category_id);
        if (! $category) {
            return;
        }
        $allowed = $category->attributes->keyBy('key');

        // Remove values for attributes not belonging to the selected category
        $product->attributeValues()
            ->whereNotIn('attribute_id', $allowed->pluck('id')->all() ?: [0])
            ->delete();

        foreach ($attributes as $key => $raw) {
            $attr = $allowed->get($key);
            if (! $attr) {
                continue;
            }
            $valueText = null;
            $valueNumber = null;

            if ($attr->data_type === 'number') {
                if ($raw === null || $raw === '') {
                    $product->attributeValues()->where('attribute_id', $attr->id)->delete();
                    continue;
                }
                $valueNumber = (float) $raw;
            } elseif ($attr->data_type === 'bool') {
                if ($raw === null || $raw === '') {
                    $product->attributeValues()->where('attribute_id', $attr->id)->delete();
                    continue;
                }
                $truthy = filter_var($raw, FILTER_VALIDATE_BOOLEAN, FILTER_NULL_ON_FAILURE);
                $valueText = $truthy === null ? ((string) $raw === '1' ? '1' : '0') : ($truthy ? '1' : '0');
            } else {
                if ($raw === null || $raw === '' || (is_array($raw) && count($raw) === 0)) {
                    $product->attributeValues()->where('attribute_id', $attr->id)->delete();
                    continue;
                }
                $valueText = is_array($raw) ? implode(',', array_map('strval', $raw)) : trim((string) $raw);
            }

            ProductAttributeValue::updateOrCreate(
                ['product_id' => $product->id, 'attribute_id' => $attr->id],
                ['value_text' => $valueText, 'value_number' => $valueNumber]
            );
        }
    }

    private function syncVariants(Product $product, array $variants): void
    {
        $keepIds = [];
        foreach ($variants as $row) {
            $name = trim((string) ($row['name'] ?? ''));
            if ($name === '') {
                continue;
            }
            $payload = [
                'name' => $name,
                'sku' => $row['sku'] ?? null,
                'price_delta_egp' => Money::decimal($row['price_delta_egp'] ?? 0),
                'stock_quantity' => (int) ($row['stock_quantity'] ?? 0),
                'is_active' => array_key_exists('is_active', $row) ? (bool) $row['is_active'] : true,
            ];
            $id = isset($row['id']) ? (int) $row['id'] : 0;
            if ($id && ProductVariant::where('product_id', $product->id)->whereKey($id)->exists()) {
                $variant = ProductVariant::where('product_id', $product->id)->whereKey($id)->first();
                $variant->update($payload);
            } else {
                $variant = ProductVariant::create(array_merge($payload, ['product_id' => $product->id]));
            }
            $keepIds[] = $variant->id;
        }
        ProductVariant::where('product_id', $product->id)
            ->when(count($keepIds) > 0, fn ($q) => $q->whereNotIn('id', $keepIds))
            ->delete();
    }
}
