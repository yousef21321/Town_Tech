<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BuildItem extends Model
{
    protected $fillable = ['build_id', 'product_id', 'slot', 'quantity', 'unit_price_egp'];

    protected function casts(): array
    {
        return ['quantity' => 'integer', 'unit_price_egp' => 'decimal:2'];
    }

    public function build()
    {
        return $this->belongsTo(Build::class);
    }

    public function product()
    {
        return $this->belongsTo(Product::class);
    }
}
