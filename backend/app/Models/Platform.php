<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Platform extends Model
{
    protected $fillable = [
        'name', 'name_en', 'slug', 'sockets', 'is_active', 'sort_order',
    ];

    protected function casts(): array
    {
        return [
            'sockets' => 'array',
            'is_active' => 'boolean',
            'sort_order' => 'integer',
        ];
    }

    public function scopeActive($query)
    {
        return $query->where('is_active', true);
    }

    public function socketsList(): array
    {
        $sockets = $this->sockets;
        if (is_string($sockets)) {
            $decoded = json_decode($sockets, true);
            $sockets = is_array($decoded) ? $decoded : [];
        }
        if (!is_array($sockets)) return [];
        $out = [];
        foreach ($sockets as $s) {
            $s = strtoupper(trim((string) $s));
            if ($s !== '' && !in_array($s, $out, true)) $out[] = $s;
        }
        return $out;
    }

    /**
     * Map of active platform slug => sockets list.
     */
    public static function activeMap(): array
    {
        return static::active()->orderBy('sort_order')->orderBy('id')->get()
            ->mapWithKeys(fn (self $p) => [$p->slug => $p->socketsList()])
            ->all();
    }

    public static function activeSlugs(): array
    {
        return static::active()->orderBy('sort_order')->orderBy('id')->pluck('slug')->all();
    }
}
