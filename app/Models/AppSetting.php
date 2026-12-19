<?php

namespace App\Models;

use App\Support\ShamCash;
use Illuminate\Database\Eloquent\Model;

class AppSetting extends Model
{
    protected $primaryKey = 'key';

    public $incrementing = false;

    protected $keyType = 'string';

    protected $fillable = [
        'key',
        'value',
    ];

    protected function casts(): array
    {
        return [
            'value' => 'json',
        ];
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $setting = static::find($key);

        return $setting ? $setting->value : $default;
    }

    public static function set(string $key, mixed $value): void
    {
        static::updateOrCreate(['key' => $key], ['value' => $value]);
    }

    public static function isShamCashEnabled(): bool
    {
        return (bool) static::get(ShamCash::ENABLED_KEY, false);
    }

    public static function isCansEnabled(): bool
    {
        return (bool) static::get('cans_enabled', false);
    }

    public static function isCanItemsEnabled(): bool
    {
        return (bool) static::get('can_items_enabled', true);
    }

    public static function isStockLeftVisible(): bool
    {
        return (bool) static::get('show_stock_left', true);
    }

    public static function lowStockFireThreshold(): int
    {
        return max(1, (int) static::get('low_stock_fire_threshold', 100));
    }
}
