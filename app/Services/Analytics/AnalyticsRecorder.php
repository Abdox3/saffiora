<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use Illuminate\Support\Facades\Session;

/**
 * First-party web & e-commerce event logging.
 */
class AnalyticsRecorder
{
    public const FUNNEL_STEPS = [
        'can_viewed',
        'can_selected',
        'items_selected',
        'checkout_started',
        'order_placed',
    ];

    /**
     * @param  array{
     *     session_id?: ?string,
     *     visitor_id?: ?string,
     *     is_returning?: bool,
     *     path?: ?string,
     *     referrer_host?: ?string,
     *     referrer_url?: ?string,
     *     utm_source?: ?string,
     *     utm_medium?: ?string,
     *     utm_campaign?: ?string,
     *     device_type?: ?string,
     *     target?: ?string,
     *     order_id?: ?int,
     *     product_id?: ?int,
     *     recommendation_set_id?: ?int,
     *     channel?: string,
     *     properties?: ?array<string, mixed>,
     * }  $context
     */
    public function record(string $name, array $context = []): ?AnalyticsEvent
    {
        if (! config('naqsha.analytics.enabled', true)) {
            return null;
        }

        return AnalyticsEvent::create([
            'name' => $name,
            'session_id' => $context['session_id'] ?? $this->sessionId(),
            'visitor_id' => $context['visitor_id'] ?? null,
            'is_returning' => (bool) ($context['is_returning'] ?? false),
            'path' => $context['path'] ?? null,
            'referrer_host' => $context['referrer_host'] ?? null,
            'referrer_url' => $context['referrer_url'] ?? null,
            'utm_source' => $context['utm_source'] ?? null,
            'utm_medium' => $context['utm_medium'] ?? null,
            'utm_campaign' => $context['utm_campaign'] ?? null,
            'device_type' => $context['device_type'] ?? null,
            'target' => $context['target'] ?? null,
            'order_id' => $context['order_id'] ?? null,
            'product_id' => $context['product_id'] ?? null,
            'recommendation_set_id' => $context['recommendation_set_id'] ?? null,
            'properties' => $context['properties'] ?? null,
            'locale' => app()->getLocale(),
            'channel' => $context['channel'] ?? 'web',
        ]);
    }

    protected function sessionId(): ?string
    {
        return Session::isStarted() ? Session::getId() : null;
    }
}
