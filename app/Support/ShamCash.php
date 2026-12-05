<?php

namespace App\Support;

use App\Models\AppSetting;
use Illuminate\Support\Facades\Storage;

/**
 * Where customers send Sham Cash transfers.
 *
 * Staff toggle Sham Cash and configure its account/QR code under Store Settings;
 * `NAQSHA_SHAM_CASH_ACCOUNT` is only a fallback for a fresh install. Sham Cash is
 * disabled by default and is only offered at checkout when both enabled and configured.
 */
final class ShamCash
{
    public const ENABLED_KEY = 'sham_cash_enabled';

    public const ACCOUNT_KEY = 'sham_cash_account';

    public const ACCOUNT_NAME_KEY = 'sham_cash_account_name';

    public const QR_KEY = 'sham_cash_qr';

    public static function isEnabled(): bool
    {
        return AppSetting::isShamCashEnabled();
    }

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

        return $path !== null && Storage::disk(config('filesystems.media_disk', 'public'))->exists($path) ? $path : null;
    }

    public static function qrUrl(): ?string
    {
        $path = self::qrPath();

        return $path !== null ? Storage::disk(config('filesystems.media_disk', 'public'))->url($path) : null;
    }

    public static function isConfigured(): bool
    {
        return self::account() !== null || self::qrPath() !== null;
    }

    public static function isAvailable(): bool
    {
        return self::isEnabled() && self::isConfigured();
    }

    private static function clean(mixed $value): ?string
    {
        $value = is_string($value) ? trim($value) : null;

        return $value === '' ? null : $value;
    }
}
