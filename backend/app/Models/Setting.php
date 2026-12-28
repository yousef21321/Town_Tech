<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    protected static ?array $cache = null;

    public static function allMap(bool $fresh = false): array
    {
        if (self::$cache === null || $fresh) {
            self::$cache = static::query()->pluck('value', 'key')->toArray();
        }
        return array_merge(config('shop.settings_defaults', []), self::$cache);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $map = self::allMap();
        $value = $map[$key] ?? $default;
        if ($value === null || $value === '') {
            return $default ?? ($map[$key] ?? $default);
        }
        return $value;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (string) $value]);
        self::$cache = null;
    }

    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            static::updateOrCreate(['key' => $key], ['value' => $value === null ? null : (is_bool($value) ? ($value ? '1' : '0') : (string) $value)]);
        }
        self::$cache = null;
    }

    public static function flush(): void
    {
        self::$cache = null;
    }
}
