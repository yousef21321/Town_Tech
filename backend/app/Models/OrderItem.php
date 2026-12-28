<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class OrderItem extends Model
{
    protected $fillable = [
        'order_id', 'item_type', 'item_id', 'variant_id', 'name_snapshot',
        'unit_price_egp', 'quantity', 'parts_snapshot',
    ];

    protected function casts(): array
    {
        return [
            'unit_price_egp' => 'decimal:2',
            'quantity' => 'integer',
            'parts_snapshot' => 'array',
        ];
    }

    public function order()
    {
        return $this->belongsTo(Order::class);
    }
}
