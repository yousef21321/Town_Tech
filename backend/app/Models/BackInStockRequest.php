<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class BackInStockRequest extends Model
{
    protected $fillable = ['product_id', 'contact', 'contact_type', 'is_handled'];
    protected function casts(): array { return ['is_handled' => 'boolean']; }
    public function product() { return $this->belongsTo(Product::class); }
}
