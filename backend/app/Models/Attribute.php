<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Attribute extends Model
{
    protected $fillable = ['key', 'label_ar', 'label_en', 'data_type', 'unit', 'options'];

    protected function casts(): array
    {
        return ['options' => 'array'];
    }

    public function mainCategories()
    {
        return $this->belongsToMany(MainCategory::class, 'attribute_main_category')
            ->withPivot(['is_required', 'is_filterable', 'sort_order'])
            ->withTimestamps();
    }

    public function values()
    {
        return $this->hasMany(ProductAttributeValue::class);
    }
}
