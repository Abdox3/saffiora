<?php

namespace App\Http\Middleware;

use App\Services\Analytics\AnalyticsRecorder;
use App\Support\VisitorContext;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cookie;
use Illuminate\Support\Str;
use Symfony\Component\HttpFoundation\Response;

class TrackStorefrontVisit
{
    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $this->shouldTrack($request, $response)) {
            return $response;
        }

        $visitorId = (string) ($request->cookie(VisitorContext::VISITOR_COOKIE) ?: '');
        $firstSeen = $request->cookie(VisitorContext::FIRST_SEEN_COOKIE);
        $isNewCookie = $visitorId === '';

        if ($isNewCookie) {
            $visitorId = (string) Str::uuid();
        }

        $isReturning = ! $isNewCookie && VisitorContext::isReturningFromRequest($request);

        $referrer = $request->headers->get('referer');
        $referrerHost = VisitorContext::externalReferrerHost($referrer, $request->getHost());
        $path = '/'.ltrim($request->path(), '/');

        app(AnalyticsRecorder::class)->record('page_view', [
            'visitor_id' => $visitorId,
            'is_returning' => $isReturning,
            'path' => Str::limit($path, 255, ''),
            'referrer_host' => $referrerHost,
            'referrer_url' => $referrerHost && $referrer ? Str::limit($referrer, 500, '') : null,
            'utm_source' => $request->query('utm_source') ? Str::limit((string) $request->query('utm_source'), 100, '') : null,
            'utm_medium' => $request->query('utm_medium') ? Str::limit((string) $request->query('utm_medium'), 100, '') : null,
            'utm_campaign' => $request->query('utm_campaign') ? Str::limit((string) $request->query('utm_campaign'), 120, '') : null,
            'device_type' => VisitorContext::deviceType($request->userAgent()),
        ]);

        if ($isNewCookie || ! is_numeric($firstSeen)) {
            $minutes = 60 * 24 * 365;
            Cookie::queue(cookie(VisitorContext::VISITOR_COOKIE, $visitorId, $minutes, '/', null, $request->isSecure(), true, false, 'lax'));
            Cookie::queue(cookie(VisitorContext::FIRST_SEEN_COOKIE, (string) now()->timestamp, $minutes, '/', null, $request->isSecure(), true, false, 'lax'));
        }

        return $response;
    }

    protected function shouldTrack(Request $request, Response $response): bool
    {
        if (! config('naqsha.analytics.enabled', true)) {
            return false;
        }

        if (! $request->isMethod('GET') || $response->getStatusCode() >= 400) {
            return false;
        }

        if ($request->expectsJson() || $request->ajax() || $request->headers->has('X-Livewire')) {
            return false;
        }

        if ($request->headers->get('Purpose') === 'prefetch' || $request->headers->get('Sec-Purpose') === 'prefetch') {
            return false;
        }

        if (VisitorContext::isBot($request->userAgent())) {
            return false;
        }

        $path = ltrim($request->path(), '/');

        foreach (['admin', 'livewire', 'api', 'up', 'sitemap.xml', 'robots.txt', 'media', 'storage', 'analytics'] as $excluded) {
            if ($path === $excluded || str_starts_with($path, $excluded.'/')) {
                return false;
            }
        }

        return true;
    }
}
