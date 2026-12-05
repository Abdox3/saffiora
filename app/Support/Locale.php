<?php

namespace App\Support;

use Illuminate\Support\Facades\App;

/**
 * Arabic/RTL is the default everywhere; English/LTR is a fully supported alternative.
 */
final class Locale
{
    public const SESSION_KEY = 'naqsha.locale';

    public static function supported(): array
    {
        return array_keys(config('naqsha.locales', []));
    }

    public static function isSupported(?string $locale): bool
    {
        return $locale !== null && in_array($locale, self::supported(), true);
    }

    public static function current(): string
    {
        return App::getLocale();
    }

    public static function direction(?string $locale = null): string
    {
        return config('naqsha.locales.'.($locale ?? self::current()).'.direction', 'rtl');
    }

    public static function isRtl(?string $locale = null): bool
    {
        return self::direction($locale) === 'rtl';
    }

    /** Tailwind/flow helpers so templates never hard-code left/right. */
    public static function start(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'right' : 'left';
    }

    public static function end(?string $locale = null): string
    {
        return self::isRtl($locale) ? 'left' : 'right';
    }

    public static function name(string $locale): string
    {
        return config("naqsha.locales.{$locale}.native", $locale);
    }

    /** The text for the current language, falling back to the other when it is blank. */
    public static function pick(?string $arabic, ?string $english, ?string $locale = null): string
    {
        $arabic = trim((string) $arabic);
        $english = trim((string) $english);

        return self::isRtl($locale) ? ($arabic ?: $english) : ($english ?: $arabic);
    }

    public static function brand(?string $locale = null): string
    {
        $locale = $locale ?? self::current();

        return config('naqsha.brand.name_'.$locale) ?? config('naqsha.brand.name_ar');
    }

    public static function currencySymbol(?string $locale = null): string
    {
        $locale = $locale ?? self::current();

        return config('naqsha.currency.symbol_'.$locale) ?? config('naqsha.currency.symbol_ar');
    }

    /** @return array<string, string> locale => native name */
    public static function options(): array
    {
        return collect(config('naqsha.locales', []))
            ->mapWithKeys(fn (array $config, string $code) => [$code => $config['native']])
            ->all();
    }

    public static function formatRemainingStock(int $count, ?string $locale = null): string
    {
        $locale = $locale ?? self::current();

        if ($locale === 'ar') {
            return match (true) {
                $count === 1 => 'تبقى قطعة واحدة فقط',
                $count === 2 => 'تبقى قطعتان فقط',
                $count >= 3 && $count <= 10 => "تبقى {$count} قطع فقط",
                default => "تبقى {$count} قطعة فقط",
            };
        }

        return match (true) {
            $count === 1 => 'Only 1 piece left',
            default => "Only {$count} pieces left",
        };
    }
}
