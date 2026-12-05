<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Where customers send Sham Cash transfers.
 *
 * Staff set the account and its QR code under Store Settings; `NAQSHA_SHAM_CASH_ACCOUNT`
 * is only a fallback for a fresh install. Until one of them is set, Sham Cash is not
 * offered at checkout — a customer cannot pay into an account they are never shown.
 */
final class ShamCash
{
    public const ACCOUNT_KEY = 'sham_cash_account';

    public const ACCOUNT_NAME_KEY = 'sham_cash_account_name';

    public const QR_KEY = 'sham_cash_qr';

    public static function account(): ?string
    {
        return self::clean(AppSetting::get(self::ACCOUNT_KEY)) ?? self::clean(config('naqsha.checkout.sham_cash_account'));
    }

    public static function accountName(): ?string
    {
        return self::clean(AppSetting::get(self::ACCOUNT_NAME_KEY));
    }

    public static function qrPath(): ?string
    {
        $path = self::clean(AppSetting::get(self::QR_KEY));

        return $path !== null && Storage::disk('public')->exists($path) ? $path : null;
    }

    public static function qrUrl(): ?string
    {
        $path = self::qrPath();

        return $path !== null ? Storage::disk('public')->url($path) : null;
    }

    public static function isConfigured(): bool
    {
        return self::account() !== null || self::qrPath() !== null;
    }

    private static function clean(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
