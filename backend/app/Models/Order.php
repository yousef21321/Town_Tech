<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Order extends Model
{
    public const STATUS_LABELS = [
        'pending' => 'قيد المراجعة',
        'confirmed' => 'تم التأكيد',
        'preparing' => 'قيد التجهيز',
        'shipped' => 'تم الشحن',
        'delivered' => 'تم التسليم',
        'cancelled' => 'ملغي',
    ];

    public static function statusLabel(string $status): string
    {
        return self::STATUS_LABELS[$status] ?? $status;
    }

    protected $fillable = [
        'order_number', 'user_id', 'coupon_id', 'coupon_code', 'customer_name', 'phone', 'email', 'governorate',
        'address', 'notes', 'subtotal_egp', 'shipping_egp', 'discount_amount', 'total_egp', 'status',
        'payment_method', 'payment_status', 'shipping_pending', 'cancelled_reason', 'access_token',
    ];

    protected $hidden = ['access_token'];

    protected function casts(): array
    {
        return [
            'subtotal_egp' => 'decimal:2',
            'shipping_egp' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'total_egp' => 'decimal:2',
            'shipping_pending' => 'boolean',
        ];
    }

    public function items()
    {
        return $this->hasMany(OrderItem::class)->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function coupon()
    {
        return $this->belongsTo(Coupon::class);
    }
}
