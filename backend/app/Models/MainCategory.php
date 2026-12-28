<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class MainCategory extends Model
{
    protected $fillable = [
        'name', 'name_en', 'slug', 'description', 'image_url', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'sort_order' => 'integer'];
    }

    public function products()
    {
        return $this->hasMany(Product::class, 'main_category_id');
    }

    public function productTypes()
    {
        return $this->hasMany(ProductType::class, 'main_category_id')->orderBy('sort_order');
    }

    public function attributes()
    {
        return $this->belongsToMany(Attribute::class, 'attribute_main_category')
            ->withPivot(['is_required', 'is_filterable', 'sort_order'])
            ->withTimestamps()
            ->orderByPivot('sort_order');
    }
}
