<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Build extends Model
{
    protected $fillable = [
        'name', 'name_en', 'slug', 'description', 'description_en', 'platform', 'image_path', 'use_case', 'status',
        'assembly_fee_egp', 'discount_egp', 'total_egp', 'is_featured', 'sort_order',
        'user_id', 'customer_name', 'customer_phone', 'notes', 'quote_requested',
        'request_status', 'converted_order_id',
    ];

    protected function casts(): array
    {
        return [
            'assembly_fee_egp' => 'decimal:2',
            'discount_egp' => 'decimal:2',
            'total_egp' => 'decimal:2',
            'is_featured' => 'boolean',
            'quote_requested' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function items()
    {
        return $this->hasMany(BuildItem::class)->orderBy('id');
    }

    public function user()
    {
        return $this->belongsTo(User::class);
    }

    public function convertedOrder()
    {
        return $this->belongsTo(Order::class, 'converted_order_id');
    }

    public function scopePublished($query)
    {
        return $query->where('status', 'published');
    }

    public function scopeCustom($query)
    {
        return $query->where('status', 'custom');
    }

    /**
     * New build requests, using the same mapping as the admin list: a custom
     * build with no explicit request status is treated as a new request.
     */
    public function scopeNewRequests($query)
    {
        return $query->where('status', 'custom')
            ->where(function ($w) {
                $w->where('request_status', 'new')->orWhereNull('request_status');
            });
    }

    public function isCustom(): bool
    {
        return $this->status === 'custom';
    }

    public function isPublished(): bool
    {
        return $this->status === 'published';
    }
}
