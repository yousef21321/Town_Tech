<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class ShippingRate extends Model
{
    protected $fillable = ['governorate', 'region', 'cost_egp', 'free_over_egp', 'is_active'];

    protected function casts(): array
    {
        return [
            'cost_egp' => 'decimal:2',
            'free_over_egp' => 'decimal:2',
            'is_active' => 'boolean',
        ];
    }
}
