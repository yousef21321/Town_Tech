<?php

namespace App\Support;

use App\Models\Attribute;
use App\Models\Brand;
use App\Models\Build;
use App\Models\BuildItem;
use App\Models\MainCategory;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductImage;
use App\Models\ProductType;
use App\Models\ProductVariant;
use App\Models\ShippingRate;
use App\Services\ImageService;
use Illuminate\Support\Facades\Storage;

class Presenter
{
    public static function img(?string $path): array
    {
        if (! $path) {
            return ['image' => null, 'image_thumb' => null];
        }
        return ['image' => $path, 'image_thumb' => app(ImageService::class)->thumbPath($path)];
    }

    public static function category(MainCategory $c, bool $withCount = false): array
    {
        return array_merge([
            'id' => $c->id,
            'name' => $c->name,
            'name_en' => $c->name_en,
            'slug' => $c->slug,
            'description' => $c->description,
            'intro_ar' => $c->intro_ar,
            'intro_en' => $c->intro_en,
            'faqs' => $c->faq_json ?? [],
            'is_active' => $c->is_active,
            'sort_order' => $c->sort_order,
            'products_count' => $withCount ? ($c->products_count ?? $c->products()->count()) : null,
        ], self::img($c->image_url));
    }

    public static function brand(Brand $b, bool $withCount = false): array
    {
        return array_merge([
            'id' => $b->id,
            'name' => $b->name,
            'slug' => $b->slug,
            'logo_url' => $b->logo_url,
            'is_active' => $b->is_active,
            'sort_order' => $b->sort_order,
            'products_count' => $withCount ? ($b->products_count ?? $b->products()->count()) : null,
        ], self::img($b->logo_url));
    }

    public static function productType(ProductType $t): array
    {
        return [
            'id' => $t->id,
            'name' => $t->name,
            'name_en' => $t->name_en,
            'slug' => $t->slug,
            'main_category_id' => $t->main_category_id,
            'is_active' => $t->is_active,
            'sort_order' => $t->sort_order,
        ];
    }

    public static function attribute(Attribute $a): array
    {
        $pivot = $a->pivot;
        return [
            'id' => $a->id,
            'key' => $a->key,
            'label_ar' => $a->label_ar,
            'label_en' => $a->label_en,
            'data_type' => $a->data_type,
            'unit' => $a->unit,
            'options' => $a->options ?? [],
            'is_required' => $pivot ? (bool) $pivot->is_required : false,
            'is_filterable' => $pivot ? (bool) $pivot->is_filterable : false,
            'sort_order' => $pivot ? (int) $pivot->sort_order : 0,
        ];
    }

    public static function productCard(Product $p, bool $withAdmin = false): array
    {
        $p->loadMissing(['brand', 'mainCategory', 'images']);
        $img = $p->mainImagePath();
        $brand = $p->brand;
        $showBrand = $brand && ($withAdmin || $brand->is_active);
        $data = array_merge([
            'id' => $p->id,
            'name' => $p->name,
            'name_en' => $p->name_en,
            'slug' => $p->slug,
            'sku' => $p->sku,
            'brand' => $showBrand ? ['id' => $brand->id, 'name' => $brand->name, 'slug' => $brand->slug] : null,
            'category' => $p->mainCategory ? [
                'id' => $p->mainCategory->id,
                'name' => $p->mainCategory->name,
                'name_en' => $p->mainCategory->name_en,
                'slug' => $p->mainCategory->slug,
            ] : null,
            'price_egp' => Money::decimal($p->price_egp),
            'build_price_egp' => $p->build_price_egp !== null ? Money::decimal($p->build_price_egp) : null,
            'compare_at_price_egp' => $p->compare_at_price_egp !== null ? Money::decimal($p->compare_at_price_egp) : null,
            'stock_quantity' => $p->stock_quantity,
            'in_stock' => $p->stock_quantity > 0,
            'platform' => $p->platform ?? 'shared',
            'can_build' => $p->isBuildable(),
            'build_slot' => self::slotForCategorySlug($p->mainCategory?->slug),
            'warranty_months' => $p->warranty_months,
            'created_at' => $p->created_at?->toIso8601String(),
        ], self::img($img));

        if ($withAdmin) {
            $data = array_merge($data, [
                'name_en' => $p->name_en,
                'description' => $p->description,
                'description_en' => $p->description_en,
                'brand_id' => $p->brand_id,
                'main_category_id' => $p->main_category_id,
                'main_category' => $p->mainCategory ? [
                    'id' => $p->mainCategory->id,
                    'name' => $p->mainCategory->name,
                    'name_en' => $p->mainCategory->name_en,
                    'slug' => $p->mainCategory->slug,
                ] : null,
                'product_type_id' => $p->product_type_id,
                'platform' => $p->platform ?? 'shared',
                'price_usd' => $p->price_usd !== null ? Money::decimal($p->price_usd) : null,
                'low_stock_alert' => $p->low_stock_alert,
                'status' => $p->status,
                'is_active' => $p->is_active,
                'sort_order' => $p->sort_order,
                'is_low_stock' => $p->stock_quantity <= $p->low_stock_alert,
            ]);
        }

        return $data;
    }


    public static function productAdminDetail(Product $p): array
    {
        $detail = self::productDetail($p);
        $admin = self::productCard($p, true);
        return array_merge($detail, $admin, [
            'attribute_map' => $p->attributeMap(),
        ]);
    }

    public static function productDetail(Product $p): array
    {
        $p->loadMissing(['brand', 'mainCategory', 'productType', 'images', 'variants', 'attributeValues.attribute']);
        $card = self::productCard($p);

        $images = $p->images->map(function (ProductImage $img) {
            $thumb = app(ImageService::class)->thumbPath($img->path);
            return ['id' => $img->id, 'path' => $img->path, 'thumb' => $thumb, 'sort_order' => $img->sort_order];
        })->values()->all();

        $variants = $p->variants->map(fn (ProductVariant $v) => [
            'id' => $v->id,
            'name' => $v->name,
            'sku' => $v->sku,
            'price_delta_egp' => Money::decimal($v->price_delta_egp),
            'stock_quantity' => $v->stock_quantity,
            'is_active' => $v->is_active,
        ])->values()->all();

        $attributeMap = $p->attributeMap();
        $categoryAttributes = $p->mainCategory
            ? $p->mainCategory->attributes()->get()
            : collect();
        $attributes = [];
        foreach ($categoryAttributes as $attr) {
            if (! array_key_exists($attr->key, $attributeMap)) {
                continue;
            }
            $value = $attributeMap[$attr->key];
            if ($value === null || $value === '') {
                continue;
            }
            $attributes[] = [
                'key' => $attr->key,
                'label_ar' => $attr->label_ar,
                'label_en' => $attr->label_en,
                'unit' => $attr->unit,
                'data_type' => $attr->data_type,
                'value' => $value,
                'display' => self::attributeDisplay($attr, $value),
            ];
        }

        $related = Product::published()
            ->where('main_category_id', $p->main_category_id)
            ->where('id', '!=', $p->id)
            ->with(['brand', 'mainCategory', 'images'])
            ->orderByDesc('id')
            ->limit(4)
            ->get()
            ->map(fn (Product $r) => self::productCard($r))
            ->all();

        $complementSlots = [
            'graphics-cards' => ['power-supplies', 'cases'],
            'processors' => ['motherboards', 'cooling'],
            'motherboards' => ['processors', 'memory', 'cooling'],
            'memory' => ['storage'],
            'power-supplies' => ['graphics-cards', 'cases'],
            'cases' => ['graphics-cards', 'power-supplies'],
            'storage' => ['memory'],
            'cooling' => ['processors'],
        ];
        $complementCategories = $complementSlots[$p->mainCategory?->slug ?? ''] ?? [];
        $complementary = $complementCategories
            ? Product::published()->where('stock_quantity', '>', 0)->where('id', '!=', $p->id)
                ->whereHas('mainCategory', fn ($q) => $q->whereIn('slug', $complementCategories))
                ->with(['brand', 'mainCategory', 'images'])->orderByDesc('id')->limit(4)->get()
                ->map(fn (Product $r) => self::productCard($r))->all()
            : [];

        return array_merge($card, [
            'description' => $p->description,
            'description_en' => $p->description_en,
            'why_ar' => $p->why_ar,
            'why_en' => $p->why_en,
            'gaming_estimates' => $p->gaming_estimates ?? [],
            'price_usd' => $p->price_usd !== null ? Money::decimal($p->price_usd) : null,
            'product_type' => $p->productType ? self::productType($p->productType) : null,
            'images' => $images,
            'variants' => $variants,
            'attributes' => $attributes,
            'attribute_groups' => [
                ['title' => $p->mainCategory?->name ?? 'المواصفات', 'title_en' => $p->mainCategory?->name_en ?: 'Specifications', 'attributes' => $attributes],
            ],
            'attribute_map' => $attributeMap,
            'related' => $related,
            'complementary' => $complementary,
        ]);
    }

    public static function attributeDisplay(Attribute $attr, mixed $value): string
    {
        if ($attr->data_type === 'bool') {
            $truthy = in_array(strtolower((string) $value), ['1', 'true', 'yes', 'نعم'], true);
            return $truthy ? 'نعم' : 'لا';
        }
        $text = is_float($value) && floor($value) == $value ? (string) (int) $value : (string) $value;
        return $attr->unit ? $text.' '.$attr->unit : $text;
    }

    public static function slotForCategorySlug(?string $slug): ?string
    {
        if (! $slug) {
            return null;
        }
        $slot = array_search($slug, config('shop.slot_categories', []), true);
        return $slot === false ? null : $slot;
    }

    public static function slotLabel(string $slot, bool $en = false): string
    {
        foreach (config('shop.slots', []) as $s) {
            if ($s['key'] === $slot) {
                return $en ? $s['label_en'] : $s['label_ar'];
            }
        }
        return $slot;
    }

    public static function buildCard(Build $b, bool $withAdmin = false): array
    {
        $b->loadMissing(['items.product.images', 'items.product.brand', 'items.product.mainCategory']);
        $partsCount = $b->items->sum('quantity');
        $imagePath = $b->image_path;
        if ($imagePath && ! Storage::disk('public')->exists($imagePath)) {
            $imagePath = null;
        }
        if (! $imagePath) {
            $imagePath = $b->items->first(fn ($item) => $item->product?->mainImagePath())?->product?->mainImagePath();
        }
        $data = array_merge([
            'id' => $b->id,
            'name' => $b->name,
            'name_en' => $b->name_en,
            'slug' => $b->slug,
            'description' => $b->description,
            'description_en' => $b->description_en,
            'platform' => $b->platform,
            'use_case' => $b->use_case,
            'status' => $b->status,
            'assembly_fee_egp' => Money::decimal($b->assembly_fee_egp),
            'discount_egp' => Money::decimal($b->discount_egp),
            'total_egp' => Money::decimal($b->total_egp),
            'is_featured' => (bool) $b->is_featured,
            'parts_count' => (int) $partsCount,
            'parts_rows' => $b->items->count(),
        ], self::img($imagePath));

        if ($withAdmin) {
            $data = array_merge($data, [
                'sort_order' => $b->sort_order,
                'user_id' => $b->user_id,
                'customer_name' => $b->customer_name,
                'customer_phone' => $b->customer_phone,
                'notes' => $b->notes,
                'quote_requested' => (bool) $b->quote_requested,
                'request_status' => $b->request_status ?: ($b->status === 'custom' ? 'new' : null),
                'converted_order_id' => $b->converted_order_id,
                'created_at' => $b->created_at?->toIso8601String(),
                'updated_at' => $b->updated_at?->toIso8601String(),
            ]);
        }
        return $data;
    }

    public static function buildItemLine(BuildItem $item): array
    {
        $p = $item->product;
        $img = $p ? $p->mainImagePath() : null;
        $lineTotal = Money::toPiasters($item->unit_price_egp) * max(1, (int) $item->quantity);
        return array_merge([
            'id' => $item->id,
            'slot' => $item->slot,
            'slot_label_ar' => self::slotLabel($item->slot),
            'slot_label_en' => self::slotLabel($item->slot, true),
            'product_id' => $item->product_id,
            'name' => $p?->name ?? 'قطعة محذوفة',
            'name_en' => $p?->name_en,
            'slug' => $p?->slug,
            'brand' => $p?->brand ? ['id' => $p->brand->id, 'name' => $p->brand->name, 'slug' => $p->brand->slug] : null,
            'platform' => $p?->platform ?? 'shared',
            'quantity' => (int) $item->quantity,
            'unit_price_egp' => Money::decimal($item->unit_price_egp),
            'line_total_egp' => Money::fromPiasters($lineTotal),
            'stock_quantity' => $p?->stock_quantity ?? 0,
        ], self::img($img));
    }

    public static function buildDetail(Build $b): array
    {
        $b->loadMissing(['items.product.brand', 'items.product.images', 'items.product.mainCategory']);
        $card = self::buildCard($b);
        $items = $b->items->map(fn (BuildItem $item) => self::buildItemLine($item))->values()->all();

        $subtotalPi = 0;
        foreach ($b->items as $item) {
            $subtotalPi += Money::toPiasters($item->unit_price_egp) * max(1, (int) $item->quantity);
        }

        return array_merge($card, [
            'items' => $items,
            'summary' => [
                'parts_subtotal_egp' => Money::fromPiasters($subtotalPi),
                'assembly_fee_egp' => Money::decimal($b->assembly_fee_egp),
                'discount_egp' => Money::decimal($b->discount_egp),
                'total_egp' => Money::decimal($b->total_egp),
            ],
        ]);
    }

    public static function shippingRate(ShippingRate $r): array
    {
        return [
            'id' => $r->id,
            'governorate' => $r->governorate,
            'region' => $r->region,
            'cost_egp' => Money::decimal($r->cost_egp),
            'free_over_egp' => $r->free_over_egp !== null ? Money::decimal($r->free_over_egp) : null,
            'is_active' => (bool) $r->is_active,
        ];
    }

    public static function orderItem(OrderItem $item): array
    {
        $lineTotal = Money::toPiasters($item->unit_price_egp) * max(1, (int) $item->quantity);

        $image = null;
        $imageThumb = null;
        if ($item->item_type === 'product' && $item->item_id) {
            $product = Product::with('images')->find($item->item_id);
            $image = $product?->mainImagePath();
            $imageThumb = $image ? app(ImageService::class)->thumbPath($image) : null;
        } elseif ($item->item_type === 'build' && $item->item_id) {
            $build = Build::find($item->item_id);
            $image = $build?->image_url;
            $imageThumb = $image;
        }

        return [
            'id' => $item->id,
            'item_type' => $item->item_type,
            'item_id' => $item->item_id,
            'variant_id' => $item->variant_id,
            'name' => $item->name_snapshot,
            'image' => $image,
            'image_thumb' => $imageThumb,
            'unit_price_egp' => Money::decimal($item->unit_price_egp),
            'quantity' => (int) $item->quantity,
            'line_total_egp' => Money::fromPiasters($lineTotal),
            'parts' => $item->parts_snapshot ?? [],
        ];
    }

    public static function order(Order $order, bool $withAccessToken = false): array
    {
        $order->loadMissing('items');
        $data = [
            'id' => $order->id,
            'order_number' => $order->order_number,
            'user_id' => $order->user_id,
            'coupon_id' => $order->coupon_id,
            'coupon_code' => $order->coupon_code,
            'customer_name' => $order->customer_name,
            'phone' => $order->phone,
            'email' => $order->email,
            'governorate' => $order->governorate,
            'address' => $order->address,
            'notes' => $order->notes,
            'subtotal_egp' => Money::decimal($order->subtotal_egp),
            'shipping_egp' => Money::decimal($order->shipping_egp),
            'discount_amount' => Money::decimal($order->discount_amount ?? 0),
            'total_egp' => Money::decimal($order->total_egp),
            'status' => $order->status,
            'payment_method' => $order->payment_method,
            'payment_status' => $order->payment_status,
            'shipping_pending' => (bool) $order->shipping_pending,
            'cancelled_reason' => $order->cancelled_reason,
            'items' => $order->items->map(fn (OrderItem $i) => self::orderItem($i))->values()->all(),
            'items_count' => $order->items->sum('quantity'),
            'created_at' => $order->created_at?->toIso8601String(),
            'updated_at' => $order->updated_at?->toIso8601String(),
        ];
        if ($withAccessToken) {
            $data['access_token'] = $order->access_token;
        }
        return $data;
    }
}
