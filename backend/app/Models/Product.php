<?php

namespace App\Models;

use App\Support\Arabic;
use Illuminate\Database\Eloquent\Model;

class Product extends Model
{
    protected $fillable = [
        'name', 'name_en', 'slug', 'description', 'description_en', 'why_ar', 'why_en', 'gaming_estimates', 'brand_id',
        'main_category_id', 'product_type_id', 'platform', 'price_egp', 'build_price_egp',
        'price_usd', 'compare_at_price_egp', 'sku', 'stock_quantity', 'low_stock_alert',
        'warranty_months', 'status', 'is_active', 'sort_order', 'search_normalized',
    ];

    protected function casts(): array
    {
        return [
            'price_egp' => 'decimal:2',
            'build_price_egp' => 'decimal:2',
            'price_usd' => 'decimal:2',
            'compare_at_price_egp' => 'decimal:2',
            'stock_quantity' => 'integer',
            'low_stock_alert' => 'integer',
            'warranty_months' => 'integer',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'gaming_estimates' => 'array',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Product $product) {
            $brandName = '';
            if ($product->brand_id) {
                $brandName = (string) Brand::whereKey($product->brand_id)->value('name');
            }
            $product->search_normalized = Arabic::normalize(implode(' ', array_filter([
                $product->name, $product->name_en, $product->sku, $brandName,
            ])));
        });
    }

    public function brand()
    {
        return $this->belongsTo(Brand::class);
    }

    public function mainCategory()
    {
        return $this->belongsTo(MainCategory::class, 'main_category_id');
    }

    public function productType()
    {
        return $this->belongsTo(ProductType::class);
    }

    public function images()
    {
        return $this->hasMany(ProductImage::class)->orderBy('sort_order')->orderBy('id');
    }

    public function variants()
    {
        return $this->hasMany(ProductVariant::class)->orderBy('id');
    }

    public function attributeValues()
    {
        return $this->hasMany(ProductAttributeValue::class);
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published')
            ->where('is_active', true)
            ->whereHas('mainCategory', fn ($q) => $q->where('is_active', true));
    }

    public function buildPrice(): string
    {
        return $this->build_price_egp !== null ? (string) $this->build_price_egp : (string) $this->price_egp;
    }

    public function isBuildable(): bool
    {
        if ($this->build_price_egp !== null) {
            return true;
        }
        $slug = $this->mainCategory?->slug;
        return $slug !== null && in_array($slug, config('shop.build_compatible_categories', []), true);
    }

    public function isPlatformLockedCategory(): bool
    {
        $slug = $this->mainCategory?->slug;
        return in_array($slug, ['processors', 'motherboards'], true);
    }

    public static function platformForSocket(?string $socket): ?string
    {
        $socket = strtoupper(trim((string) $socket));
        if ($socket === '') return null;

        $map = [];
        try {
            if (\Illuminate\Support\Facades\Schema::hasTable('platforms')) {
                $map = Platform::activeMap();
            }
        } catch (\Throwable $e) {
            $map = [];
        }
        if (!$map) {
            $map = (array) config('platforms', []);
        }

        foreach ($map as $platform => $sockets) {
            foreach ((array) $sockets as $s) {
                if (strtoupper((string) $s) === $socket) return (string) $platform;
            }
        }
        return null;
    }

    public function isInStock(): bool
    {
        return $this->stock_quantity > 0;
    }

    public function mainImagePath(): ?string
    {
        $first = $this->relationLoaded('images') ? $this->images->first() : $this->images()->first();
        return $first?->path;
    }

    /**
     * Map of attribute key => raw value (string|int|float|bool|null).
     */
    public function attributeMap(): array
    {
        $values = $this->relationLoaded('attributeValues')
            ? $this->attributeValues
            : $this->attributeValues()->with('attribute')->get();

        if (!$values->first()?->relationLoaded('attribute')) {
            $values->load('attribute');
        }

        $map = [];
        foreach ($values as $v) {
            $key = $v->attribute?->key;
            if (!$key) {
                continue;
            }
            if ($v->value_number !== null && $v->value_number !== '') {
                $map[$key] = str_contains((string) $v->value_number, '.') && (float) $v->value_number != (int) $v->value_number
                    ? (float) $v->value_number
                    : (int) $v->value_number;
            } else {
                $map[$key] = $v->value_text;
            }
        }
        return $map;
    }
}
