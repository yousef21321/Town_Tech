<?php

namespace App\Support;

use Illuminate\Support\Str;

class Slug
{
    public static function make(string $base, string $modelClass, ?int $ignoreId = null, string $fallbackPrefix = 'item'): string
    {
        $slug = Str::slug($base);
        if ($slug === '') {
            $slug = $fallbackPrefix.'-'.Str::lower(Str::random(6));
        }
        $original = $slug;
        $i = 2;
        while (
            $modelClass::query()
                ->where('slug', $slug)
                ->when($ignoreId, fn ($q) => $q->where('id', '!=', $ignoreId))
                ->exists()
        ) {
            $slug = $original.'-'.$i;
            $i++;
        }
        return $slug;
    }
}
