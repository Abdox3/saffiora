<?php

namespace App\Support;

use Illuminate\Http\Request;
use Illuminate\Support\Str;

final class VisitorContext
{
    public const VISITOR_COOKIE = 'saffiora_vid';

    public const FIRST_SEEN_COOKIE = 'saffiora_first_seen';

    public static function isBot(?string $userAgent): bool
    {
        if (! filled($userAgent)) {
            return false;
        }

        return (bool) preg_match(
            '/bot|crawl|spider|slurp|mediapartners|bingpreview|facebookexternalhit|whatsapp|telegrambot|headless|lighthouse|pingdom|uptimerobot/i',
            $userAgent
        );
    }

    public static function deviceType(?string $userAgent): string
    {
        if (! filled($userAgent)) {
            return 'desktop';
        }

        if (preg_match('/ipad|tablet|playbook|silk|(android(?!.*mobile))/i', $userAgent)) {
            return 'tablet';
        }

        if (preg_match('/mobile|iphone|ipod|android|blackberry|iemobile|opera mini/i', $userAgent)) {
            return 'mobile';
        }

        return 'desktop';
    }

    public static function externalReferrerHost(?string $referrer, string $currentHost): ?string
    {
        if (! filled($referrer)) {
            return null;
        }

        $host = parse_url($referrer, PHP_URL_HOST);

        if (! is_string($host) || $host === '') {
            return null;
        }

        $normalized = strtolower(preg_replace('/^www\./i', '', $host) ?? $host);
        $own = strtolower(preg_replace('/^www\./i', '', $currentHost) ?? $currentHost);

        if ($normalized === '' || $normalized === $own || str_ends_with($normalized, '.'.$own)) {
            return null;
        }

        return Str::limit($normalized, 120, '');
    }

    /**
     * Normalize UTM source or referrer host into a clean GA-style channel label.
     *
     * @return array{key: string, label: string, color: string}
     */
    public static function classifySource(?string $utmSource, ?string $referrerHost): array
    {
        $raw = strtolower(trim((string) ($utmSource ?: $referrerHost ?: '')));

        if ($raw === '' || $raw === 'direct') {
            return [
                'key' => 'direct',
                'label' => __('naqsha.admin.analytics.source_direct'),
                'color' => '#d97706',
            ];
        }

        $known = [
            'google' => ['label' => 'Google', 'color' => '#2563eb'],
            'instagram' => ['label' => 'Instagram', 'color' => '#db2777'],
            'l.instagram' => ['label' => 'Instagram', 'color' => '#db2777'],
            'facebook' => ['label' => 'Facebook', 'color' => '#1d4ed8'],
            'fb' => ['label' => 'Facebook', 'color' => '#1d4ed8'],
            'l.facebook' => ['label' => 'Facebook', 'color' => '#1d4ed8'],
            'm.facebook' => ['label' => 'Facebook', 'color' => '#1d4ed8'],
            'tiktok' => ['label' => 'TikTok', 'color' => '#111827'],
            'whatsapp' => ['label' => 'WhatsApp', 'color' => '#16a34a'],
            'wa.me' => ['label' => 'WhatsApp', 'color' => '#16a34a'],
            'youtube' => ['label' => 'YouTube', 'color' => '#dc2626'],
            'youtu.be' => ['label' => 'YouTube', 'color' => '#dc2626'],
            'twitter' => ['label' => 'X / Twitter', 'color' => '#0ea5e9'],
            'x.com' => ['label' => 'X / Twitter', 'color' => '#0ea5e9'],
            't.co' => ['label' => 'X / Twitter', 'color' => '#0ea5e9'],
            'snapchat' => ['label' => 'Snapchat', 'color' => '#eab308'],
            'telegram' => ['label' => 'Telegram', 'color' => '#0284c7'],
            't.me' => ['label' => 'Telegram', 'color' => '#0284c7'],
            'bing' => ['label' => 'Bing', 'color' => '#0d9488'],
        ];

        foreach ($known as $needle => $meta) {
            if ($raw === $needle || str_contains($raw, $needle)) {
                return [
                    'key' => Str::slug($meta['label']),
                    'label' => $meta['label'],
                    'color' => $meta['color'],
                ];
            }
        }

        return [
            'key' => $raw,
            'label' => $raw,
            'color' => '#6366f1',
        ];
    }

    public static function isReturningFromRequest(Request $request): bool
    {
        $firstSeen = $request->cookie(self::FIRST_SEEN_COOKIE);

        if (! is_numeric($firstSeen)) {
            return false;
        }

        // A visitor whose first-seen cookie is older than 30 minutes is counted as returning.
        return (now()->timestamp - (int) $firstSeen) >= 1800;
    }
}
