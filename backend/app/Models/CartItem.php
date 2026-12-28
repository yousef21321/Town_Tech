<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class CartItem extends Model
{
    protected $fillable = [
        'cart_id', 'item_type', 'item_id', 'variant_id', 'quantity', 'unit_price_egp', 'meta',
    ];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'unit_price_egp' => 'decimal:2',
            'meta' => 'array',
        ];
    }

    public function cart()
    {
        return $this->belongsTo(Cart::class);
    }
}
