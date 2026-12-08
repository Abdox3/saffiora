<?php

namespace App\Http\Controllers;

use App\Services\Analytics\AnalyticsRecorder;
use App\Support\VisitorContext;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Illuminate\Support\Str;

class WebAnalyticsController extends Controller
{
    public function click(Request $request, AnalyticsRecorder $recorder): Response
    {
        if (VisitorContext::isBot($request->userAgent())) {
            return response()->noContent();
        }

        $data = $request->validate([
            'target' => ['required', 'string', 'max:255'],
            'path' => ['nullable', 'string', 'max:255'],
            'href' => ['nullable', 'string', 'max:500'],
        ]);

        $visitorId = (string) ($request->cookie(VisitorContext::VISITOR_COOKIE) ?: '');
        $referrer = $request->headers->get('referer');

        $recorder->record('click', [
            'visitor_id' => $visitorId !== '' ? $visitorId : null,
            'is_returning' => $visitorId !== '' && VisitorContext::isReturningFromRequest($request),
            'path' => Str::limit((string) ($data['path'] ?? '/'), 255, ''),
            'target' => Str::limit(trim($data['target']), 255, ''),
            'referrer_host' => VisitorContext::externalReferrerHost($referrer, $request->getHost()),
            'device_type' => VisitorContext::deviceType($request->userAgent()),
            'properties' => filled($data['href'] ?? null) ? ['href' => $data['href']] : null,
        ]);

        return response()->noContent();
    }
}
