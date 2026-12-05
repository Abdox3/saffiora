<?php

namespace App\Services\Analytics;

use App\Models\AnalyticsEvent;
use Illuminate\Support\Facades\Session;

/**
 * Cheap event logging from day one. Dashboards can be built against this later; the events
 * themselves are impossible to reconstruct after the fact.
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
     * @param  array{session_id?: ?string, order_id?: ?int, product_id?: ?int,
     *     recommendation_set_id?: ?int, channel?: string, properties?: array}  $context
     */
    public function record(string $name, array $context = []): ?AnalyticsEvent
    {
        if (! config('naqsha.analytics.enabled', true)) {
            return null;
        }

        return AnalyticsEvent::create([
            'name' => $name,
            'session_id' => $context['session_id'] ?? $this->sessionId(),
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
