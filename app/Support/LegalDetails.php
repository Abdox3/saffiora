<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * The business facts printed on the privacy policy and account deletion pages.
 */
final class LegalDetails
{
    /** @return list<string> config keys that still need a value */
    public static function missing(): array
    {
        return array_keys(array_filter(
            (array) config('naqsha.legal'),
            fn (mixed $value): bool => blank($value),
        ));
    }

    public static function isComplete(): bool
    {
        return self::missing() === [];
    }

    /**
     * Replacements for the `legal` language lines. A missing value reads as a bracketed
     * blank, which only the local preview can show.
     *
     * @return array<string, string>
     */
    public static function replacements(): array
    {
        $locale = Locale::current();

        return [
            'brand' => Locale::brand(),
            'owner' => self::text("owner_{$locale}", 'owner'),
            'address' => self::text("address_{$locale}", 'address'),
            'email' => self::text('contact_email', 'contact_email'),
            'order_period' => self::period('order_retention_years', 'years'),
            'usage_period' => self::period('usage_retention_months', 'months'),
            'reply_period' => self::period('reply_days', 'days'),
            'age' => self::text('minimum_age', 'minimum_age'),
            'updated' => self::updatedOn(),
        ];
    }

    private static function text(string $key, string $blank): string
    {
        $value = config("naqsha.legal.{$key}");

        return filled($value) ? (string) $value : self::blank($blank);
    }

    private static function period(string $key, string $unit): string
    {
        $value = config("naqsha.legal.{$key}");

        return filled($value)
            ? trans_choice("legal.periods.{$unit}", (int) $value, ['count' => (int) $value])
            : self::blank($key);
    }

    private static function updatedOn(): string
    {
        $value = config('naqsha.legal.updated_on');

        return filled($value)
            ? Carbon::parse($value)->locale(Locale::current())->translatedFormat('j F Y')
            : self::blank('updated_on');
    }

    private static function blank(string $key): string
    {
        return '['.__("legal.blanks.{$key}").']';
    }
}
