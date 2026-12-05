<?php

namespace App\Support;

use App\Models\AppSetting;

/**
 * The shop's own address and opening hours, shown wherever a customer can collect an
 * order. Edited under Store Settings so changing branch details never needs a deploy.
 */
final class StoreDetails
{
    public const ADDRESS_KEY = 'store_address';

    public const HOURS_KEY = 'store_hours';

    /** @var array<string, array{ar: string, en: string}> */
    private const DEFAULTS = [
        self::ADDRESS_KEY => ['ar' => 'حلب', 'en' => 'Aleppo'],
        self::HOURS_KEY => ['ar' => 'يومياً من 10 صباحاً حتى 10 مساءً', 'en' => 'Daily, 10 AM – 10 PM'],
    ];

    public static function address(?string $locale = null): string
    {
        return self::localized(self::ADDRESS_KEY, $locale);
    }

    public static function hours(?string $locale = null): string
    {
        return self::localized(self::HOURS_KEY, $locale);
    }

    /** @return array{ar: string, en: string} */
    public static function stored(string $key): array
    {
        $value = AppSetting::get($key);
        $value = is_array($value) ? $value : [];

        return [
            'ar' => trim((string) ($value['ar'] ?? '')) ?: self::DEFAULTS[$key]['ar'],
            'en' => trim((string) ($value['en'] ?? '')) ?: self::DEFAULTS[$key]['en'],
        ];
    }

    private static function localized(string $key, ?string $locale): string
    {
        $locale = $locale ?? Locale::current();
        $values = self::stored($key);

        return $values[$locale] ?? $values['ar'];
    }
}
