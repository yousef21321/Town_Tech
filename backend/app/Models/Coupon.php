<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Coupon extends Model
{
    protected $fillable = [
        'code', 'description', 'type', 'value', 'min_order_total', 'max_discount',
        'starts_at', 'ends_at', 'usage_limit_total', 'usage_limit_per_user',
        'applies_to', 'is_active',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'decimal:2',
            'min_order_total' => 'decimal:2',
            'max_discount' => 'decimal:2',
            'starts_at' => 'datetime',
            'ends_at' => 'datetime',
            'usage_limit_total' => 'integer',
            'usage_limit_per_user' => 'integer',
            'is_active' => 'boolean',
        ];
    }

    public function categories()
    {
        return $this->belongsToMany(MainCategory::class, 'coupon_category');
    }

    public function products()
    {
        return $this->belongsToMany(Product::class, 'coupon_product');
    }

    public function redemptions()
    {
        return $this->hasMany(CouponRedemption::class);
    }

    public function setCodeAttribute($value): void
    {
        $this->attributes['code'] = strtoupper(trim((string) $value));
    }

    public static function normalizeCode(string $code): string
    {
        return strtoupper(trim($code));
    }
}
