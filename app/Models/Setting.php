<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\Cache;

/**
 * Pengaturan key-value yang diedit admin (harga premium, rekening, kontak,
 * instruksi bayar). Cache 5 menit; fallback ke config/env bila kosong.
 */
class Setting extends Model
{
    protected $fillable = ['key', 'value'];

    public static function get(string $key, mixed $default = null): mixed
    {
        return Cache::remember('setting:' . $key, 300, function () use ($key, $default) {
            $row = static::where('key', $key)->first();

            return $row?->value ?? $default;
        });
    }

    public static function put(string $key, ?string $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
        Cache::forget('setting:' . $key);
    }

    public static function flush(): void
    {
        Cache::forget('settings:all');
    }
}
