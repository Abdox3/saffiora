<?php

namespace App\Services\Analytics;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\SelectionSource;
use App\Support\VisitorContext;
use Carbon\CarbonImmutable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * Tier 1 operational analytics: aggregation queries straight against our own tables,
 * cached for an hour. Enough for months before anything heavier is warranted.
 */
class AnalyticsQueries
{
    /** Orders that count as real demand — cancelled ones are excluded everywhere. */
    protected function countableStatuses(): array
    {
        return collect(OrderStatus::cases())
            ->reject(fn (OrderStatus $s) => in_array($s, [OrderStatus::Cancelled, OrderStatus::Returned], true))
            ->map(fn (OrderStatus $s) => $s->value)
            ->all();
    }

    protected function remember(string $metric, DateRange $range, callable $callback)
    {
        $key = $range->cacheKey($metric);
        $cached = Cache::get($key);

        if ($cached instanceof \__PHP_Incomplete_Class) {
            Cache::forget($key);
            $cached = null;
        }

        if ($cached !== null) {
            return $cached;
        }

        $fresh = $callback();
        Cache::put(
            $key,
            $fresh,
            now()->addMinutes((int) config('naqsha.analytics.cache_ttl_minutes', 60)),
        );

        return $fresh;
    }

    public function flush(): void
    {
        foreach (array_keys(DateRange::options()) as $key) {
            $range = DateRange::make($key);
            foreach (['best_selling', 'set_adoption', 'pairings', 'averages', 'zones', 'payment_split', 'funnel', 'gross_margin', 'traffic_overview', 'traffic_series', 'traffic_sources', 'top_pages', 'top_clicks', 'device_breakdown'] as $metric) {
                Cache::forget($range->cacheKey($metric.'.can'));
                Cache::forget($range->cacheKey($metric.'.regular'));
                Cache::forget($range->cacheKey($metric.'.hospitality_item'));
                Cache::forget($range->cacheKey($metric));
            }
        }
    }

    /** @return Collection<int, object{product_id: int, name_ar: string, name_en: ?string, units: int, revenue: float, cogs: float, profit: float}> */
    public function bestSelling(ProductType $type, DateRange $range, int $limit = 10): Collection
    {
        $result = $this->remember('best_selling.'.$type->value.'.'.$limit, $range, function () use ($type, $range, $limit) {
            $query = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->join('products', 'products.id', '=', 'order_items.product_id')
                ->where('order_items.product_type', $type->value)
                ->whereIn('orders.status', $this->countableStatuses())
                ->groupBy('order_items.product_id', 'products.name_ar', 'products.name_en')
                ->select([
                    'order_items.product_id',
                    'products.name_ar',
                    'products.name_en',
                    DB::raw('SUM(order_items.quantity) as units'),
                    DB::raw('SUM(order_items.line_total) as revenue'),
                    DB::raw('COALESCE(SUM(order_items.unit_cost * order_items.quantity), 0) as cogs'),
                    DB::raw('COALESCE(SUM(order_items.line_total - (order_items.unit_cost * order_items.quantity)), 0) as profit'),
                ])
                ->orderByDesc('units')
                ->limit($limit);

            return collect($range->apply($query)->get());
        });

        return $result instanceof Collection ? $result : collect($result);
    }

    /**
     * Share of cans filled from a curated set as-is, from a customized set, or from scratch.
     * Low adoption means the sets or the defaults are wrong.
     *
     * @return array<string, array{count: int, share: float, label: string}>
     */
    public function setAdoption(DateRange $range): array
    {
        return $this->remember('set_adoption', $range, function () use ($range) {
            $query = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereNull('order_items.linked_can_order_item_id')
                ->whereNotNull('order_items.selection_source')
                ->whereIn('orders.status', $this->countableStatuses())
                ->groupBy('order_items.selection_source')
                ->select(['order_items.selection_source', DB::raw('COUNT(*) as total')]);

            $rows = collect($range->apply($query)->get())->keyBy('selection_source');
            $total = max(1, (int) $rows->sum('total'));

            $result = [];

            foreach (SelectionSource::cases() as $source) {
                $count = (int) ($rows->get($source->value)->total ?? 0);
                $result[$source->value] = [
                    'count' => $count,
                    'share' => round($count / $total * 100, 1),
                    'label' => $source->label(),
                ];
            }

            return $result;
        });
    }

    /**
     * Which hospitality items get chosen together inside the same can, whether or not they
     * came from a formal set — the raw material for designing new sets.
     *
     * @return Collection<int, array{a: string, b: string, occurrences: int}>
     */
    public function itemPairings(DateRange $range, int $limit = 10): Collection
    {
        return $this->remember('pairings.'.$limit, $range, function () use ($range, $limit) {
            $query = DB::table('order_items as a')
                ->join('order_items as b', function ($join) {
                    $join->on('a.linked_can_order_item_id', '=', 'b.linked_can_order_item_id')
                        ->whereColumn('a.product_id', '<', 'b.product_id');
                })
                ->join('orders', 'orders.id', '=', 'a.order_id')
                ->join('products as pa', 'pa.id', '=', 'a.product_id')
                ->join('products as pb', 'pb.id', '=', 'b.product_id')
                ->whereNotNull('a.linked_can_order_item_id')
                ->whereIn('orders.status', $this->countableStatuses())
                ->groupBy('a.product_id', 'b.product_id', 'pa.name_ar', 'pb.name_ar', 'pa.name_en', 'pb.name_en')
                ->select([
                    'pa.name_ar as a_name_ar', 'pa.name_en as a_name_en',
                    'pb.name_ar as b_name_ar', 'pb.name_en as b_name_en',
                    DB::raw('COUNT(*) as occurrences'),
                ])
                ->orderByDesc('occurrences')
                ->limit($limit);

            return collect($range->apply($query)->get());
        });
    }

    /** @return array{orders: int, revenue: float, aov: float, avg_items_per_can: float} */
    public function averages(DateRange $range): array
    {
        return $this->remember('averages', $range, function () use ($range) {
            $ordersQuery = DB::table('orders')->whereIn('status', $this->countableStatuses());
            $orders = $range->apply($ordersQuery)->selectRaw('COUNT(*) as c, COALESCE(SUM(total), 0) as revenue')->first();

            $itemsQuery = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.status', $this->countableStatuses());

            $cans = (clone $itemsQuery)->whereNull('order_items.linked_can_order_item_id');
            $canCount = (int) $range->apply($cans)->sum('order_items.quantity');

            $items = (clone $itemsQuery)->whereNotNull('order_items.linked_can_order_item_id');
            $itemCount = (int) $range->apply($items)->sum('order_items.quantity');

            $orderCount = (int) ($orders->c ?? 0);

            return [
                'orders' => $orderCount,
                'revenue' => round((float) ($orders->revenue ?? 0), 2),
                'aov' => $orderCount > 0 ? round((float) $orders->revenue / $orderCount, 2) : 0.0,
                'avg_items_per_can' => $canCount > 0 ? round($itemCount / $canCount, 2) : 0.0,
            ];
        });
    }

    /**
     * Gross margin on goods: revenue less the cost of what was actually shipped, using the
     * cost snapshotted on each line at the time of sale.
     *
     * This is product margin only. Packaging, delivery and any merchant fee are real costs
     * per order but are not modelled here — they need figures the business has to supply.
     *
     * @return array{revenue: float, cogs: float, margin: float, margin_percent: float}
     */
    public function grossMargin(DateRange $range): array
    {
        return $this->remember('gross_margin', $range, function () use ($range) {
            $query = DB::table('order_items')
                ->join('orders', 'orders.id', '=', 'order_items.order_id')
                ->whereIn('orders.status', $this->countableStatuses())
                ->selectRaw('COALESCE(SUM(order_items.line_total), 0) as revenue')
                ->selectRaw('COALESCE(SUM(order_items.unit_cost * order_items.quantity), 0) as cogs');

            $row = $range->apply($query)->first();

            $revenue = round((float) ($row->revenue ?? 0), 2);
            $cogs = round((float) ($row->cogs ?? 0), 2);
            $margin = round($revenue - $cogs, 2);

            return [
                'revenue' => $revenue,
                'cogs' => $cogs,
                'margin' => $margin,
                'margin_percent' => $revenue > 0 ? round($margin / $revenue * 100, 1) : 0.0,
            ];
        });
    }

    /** A simple sorted table is enough to show where a second delivery zone would pay off. */
    public function ordersByZone(DateRange $range): Collection
    {
        $result = $this->remember('zones', $range, function () use ($range) {
            $query = DB::table('orders')
                ->leftJoin('delivery_zones', 'delivery_zones.id', '=', 'orders.delivery_zone_id')
                ->whereIn('orders.status', $this->countableStatuses())
                ->groupBy('orders.delivery_zone_id', 'delivery_zones.area_name_ar', 'delivery_zones.area_name_en')
                ->select([
                    'delivery_zones.area_name_ar',
                    'delivery_zones.area_name_en',
                    DB::raw('COUNT(*) as orders_count'),
                    DB::raw('SUM(orders.total) as revenue'),
                ])
                ->orderByDesc('orders_count');

            return collect($range->apply($query)->get());
        });

        return $result instanceof Collection ? $result : collect($result);
    }

    /** @return Collection<int, object> */
    public function paymentSplit(DateRange $range): Collection
    {
        $result = $this->remember('payment_split', $range, function () use ($range) {
            $query = DB::table('orders')
                ->whereIn('status', $this->countableStatuses())
                ->groupBy('payment_method')
                ->select([
                    'payment_method',
                    DB::raw('COUNT(*) as orders_count'),
                    DB::raw('SUM(total) as revenue'),
                ]);

            return collect($range->apply($query)->get());
        });

        return $result instanceof Collection ? $result : collect($result);
    }

    /**
     * Sessions reaching each step. Rough numbers are enough to show where people abandon.
     *
     * @return array<int, array{step: string, label: string, sessions: int, drop_off: float}>
     */
    public function funnel(DateRange $range): array
    {
        return $this->remember('funnel', $range, function () use ($range) {
            $query = DB::table('analytics_events')
                ->whereIn('name', AnalyticsRecorder::FUNNEL_STEPS)
                ->groupBy('name')
                ->select(['name', DB::raw('COUNT(DISTINCT session_id) as sessions')]);

            $rows = collect($range->apply($query, 'analytics_events.created_at')->get())->keyBy('name');

            $result = [];
            $previous = null;

            foreach (AnalyticsRecorder::FUNNEL_STEPS as $step) {
                $sessions = (int) ($rows->get($step)->sessions ?? 0);

                $result[] = [
                    'step' => $step,
                    'label' => __('naqsha.funnel.'.$step),
                    'sessions' => $sessions,
                    'drop_off' => $previous > 0 ? round((1 - $sessions / $previous) * 100, 1) : 0.0,
                ];

                $previous = $sessions;
            }

            return $result;
        });
    }

    /**
     * Headline GA-style web traffic metrics with period-over-period % deltas.
     *
     * @return array{
     *     page_views: int,
     *     clicks: int,
     *     unique_visitors: int,
     *     sessions: int,
     *     new_visitors: int,
     *     returning_visitors: int,
     *     returning_rate: float,
     *     new_rate: float,
     *     ctr: float,
     *     pages_per_session: float,
     *     deltas: array{views: ?float, clicks: ?float, visitors: ?float, orders: ?float, revenue: ?float}
     * }
     */
    public function trafficOverview(DateRange $range): array
    {
        return $this->remember('traffic_overview', $range, function () use ($range) {
            $current = $this->rawTrafficCounts($range);
            $prevRange = $range->previousPeriod();
            $prevTraffic = $prevRange ? $this->rawTrafficCounts($prevRange) : null;

            $currentOrders = $this->averages($range);
            $prevOrders = $prevRange ? $this->averages($prevRange) : null;

            $currentMargin = $this->grossMargin($range);
            $prevMargin = $prevRange ? $this->grossMargin($prevRange) : null;

            $totalClassified = $current['new_visitors'] + $current['returning_visitors'];

            return [
                'page_views' => $current['page_views'],
                'clicks' => $current['clicks'],
                'unique_visitors' => $current['unique_visitors'],
                'sessions' => $current['sessions'],
                'new_visitors' => $current['new_visitors'],
                'returning_visitors' => $current['returning_visitors'],
                'returning_rate' => $totalClassified > 0 ? round($current['returning_visitors'] / $totalClassified * 100, 1) : 0.0,
                'new_rate' => $totalClassified > 0 ? round($current['new_visitors'] / $totalClassified * 100, 1) : 0.0,
                'ctr' => $current['page_views'] > 0 ? round($current['clicks'] / $current['page_views'] * 100, 1) : 0.0,
                'pages_per_session' => $current['sessions'] > 0 ? round($current['page_views'] / $current['sessions'], 1) : 0.0,
                'deltas' => [
                    'views' => $prevTraffic ? $this->percentDelta($current['page_views'], $prevTraffic['page_views']) : null,
                    'clicks' => $prevTraffic ? $this->percentDelta($current['clicks'], $prevTraffic['clicks']) : null,
                    'visitors' => $prevTraffic ? $this->percentDelta($current['unique_visitors'], $prevTraffic['unique_visitors']) : null,
                    'orders' => $prevOrders ? $this->percentDelta($currentOrders['orders'], $prevOrders['orders']) : null,
                    'revenue' => $prevOrders ? $this->percentDelta($currentOrders['revenue'], $prevOrders['revenue']) : null,
                    'profit' => $prevMargin ? $this->percentDelta($currentMargin['margin'], $prevMargin['margin']) : null,
                ],
            ];
        });
    }

    /**
     * Time-series buckets (daily for <= 95 days, monthly for year / longer ranges) for SVG charts.
     *
     * @return list<array{bucket: string, label: string, views: int, visitors: int, clicks: int}>
     */
    public function trafficSeries(DateRange $range): array
    {
        return $this->remember('traffic_series', $range, function () use ($range) {
            $rows = $range->apply(
                DB::table('analytics_events')
                    ->whereIn('name', ['page_view', 'click'])
                    ->select(['name', 'visitor_id', 'session_id', 'created_at']),
                'analytics_events.created_at'
            )->get();

            $from = $range->from;
            $to = $range->to ?? CarbonImmutable::now();

            if (! $from) {
                $earliest = $rows->min('created_at');
                $from = $earliest ? CarbonImmutable::parse($earliest)->startOfDay() : $to->subDays(29)->startOfDay();
            }

            $monthly = $from->diffInDays($to) > 95;
            $buckets = [];

            if ($monthly) {
                $cursor = $from->startOfMonth();
                $end = $to->startOfMonth();

                while ($cursor->lessThanOrEqualTo($end)) {
                    $key = $cursor->format('Y-m');
                    $buckets[$key] = [
                        'bucket' => $key,
                        'label' => $cursor->format('M Y'),
                        'views' => 0,
                        'clicks' => 0,
                        'visitors_set' => [],
                    ];
                    $cursor = $cursor->addMonth();
                }
            } else {
                $cursor = $from->startOfDay();
                $end = $to->startOfDay();

                while ($cursor->lessThanOrEqualTo($end)) {
                    $key = $cursor->format('Y-m-d');
                    $buckets[$key] = [
                        'bucket' => $key,
                        'label' => $cursor->format('M j'),
                        'views' => 0,
                        'clicks' => 0,
                        'visitors_set' => [],
                    ];
                    $cursor = $cursor->addDay();
                }
            }

            foreach ($rows as $row) {
                $dt = CarbonImmutable::parse($row->created_at);
                $key = $monthly ? $dt->format('Y-m') : $dt->format('Y-m-d');

                if (! isset($buckets[$key])) {
                    continue;
                }

                if ($row->name === 'page_view') {
                    $buckets[$key]['views']++;
                    $vid = $row->visitor_id ?: $row->session_id;
                    if ($vid) {
                        $buckets[$key]['visitors_set'][$vid] = true;
                    }
                } elseif ($row->name === 'click') {
                    $buckets[$key]['clicks']++;
                }
            }

            return array_values(array_map(fn (array $b) => [
                'bucket' => $b['bucket'],
                'label' => $b['label'],
                'views' => $b['views'],
                'visitors' => count($b['visitors_set']),
                'clicks' => $b['clicks'],
            ], $buckets));
        });
    }

    /**
     * Where visitors came from (UTM source or external referrer host, normalized like GA4).
     *
     * @return list<array{key: string, label: string, color: string, visits: int, visitors: int, share: float}>
     */
    public function trafficSources(DateRange $range, int $limit = 8): array
    {
        return $this->remember('traffic_sources.'.$limit, $range, function () use ($range, $limit) {
            $rows = $range->apply(
                DB::table('analytics_events')
                    ->where('name', 'page_view')
                    ->select(['utm_source', 'referrer_host', 'visitor_id', 'session_id']),
                'analytics_events.created_at'
            )->get();

            $grouped = [];
            $totalVisits = 0;

            foreach ($rows as $row) {
                $classified = VisitorContext::classifySource($row->utm_source, $row->referrer_host);
                $key = $classified['key'];

                if (! isset($grouped[$key])) {
                    $grouped[$key] = [
                        'key' => $key,
                        'label' => $classified['label'],
                        'color' => $classified['color'],
                        'visits' => 0,
                        'visitors_set' => [],
                    ];
                }

                $grouped[$key]['visits']++;
                $totalVisits++;

                $vid = $row->visitor_id ?: $row->session_id;
                if ($vid) {
                    $grouped[$key]['visitors_set'][$vid] = true;
                }
            }

            usort($grouped, fn (array $a, array $b) => $b['visits'] <=> $a['visits']);

            return array_values(array_map(fn (array $item) => [
                'key' => $item['key'],
                'label' => $item['label'],
                'color' => $item['color'],
                'visits' => $item['visits'],
                'visitors' => count($item['visitors_set']),
                'share' => $totalVisits > 0 ? round($item['visits'] / $totalVisits * 100, 1) : 0.0,
            ], array_slice($grouped, 0, $limit)));
        });
    }

    /**
     * Most viewed storefront pages.
     *
     * @return list<array{path: string, views: int, visitors: int, share: float}>
     */
    public function topPages(DateRange $range, int $limit = 8): array
    {
        return $this->remember('top_pages.'.$limit, $range, function () use ($range, $limit) {
            $rows = $range->apply(
                DB::table('analytics_events')
                    ->where('name', 'page_view')
                    ->whereNotNull('path')
                    ->groupBy('path')
                    ->select([
                        'path',
                        DB::raw('COUNT(*) as views'),
                        DB::raw('COUNT(DISTINCT COALESCE(visitor_id, session_id)) as visitors'),
                    ])
                    ->orderByDesc('views')
                    ->limit($limit),
                'analytics_events.created_at'
            )->get();

            $total = max(1, (int) $rows->sum('views'));

            return $rows->map(fn ($row) => [
                'path' => (string) $row->path,
                'views' => (int) $row->views,
                'visitors' => (int) $row->visitors,
                'share' => round(((int) $row->views) / $total * 100, 1),
            ])->values()->all();
        });
    }

    /**
     * Most clicked elements / links on the storefront.
     *
     * @return list<array{target: string, path: string, clicks: int}>
     */
    public function topClicks(DateRange $range, int $limit = 8): array
    {
        return $this->remember('top_clicks.'.$limit, $range, function () use ($range, $limit) {
            $rows = $range->apply(
                DB::table('analytics_events')
                    ->where('name', 'click')
                    ->whereNotNull('target')
                    ->groupBy('target', 'path')
                    ->select([
                        'target',
                        'path',
                        DB::raw('COUNT(*) as clicks'),
                    ])
                    ->orderByDesc('clicks')
                    ->limit($limit),
                'analytics_events.created_at'
            )->get();

            return $rows->map(fn ($row) => [
                'target' => (string) $row->target,
                'path' => (string) ($row->path ?: '/'),
                'clicks' => (int) $row->clicks,
            ])->values()->all();
        });
    }

    /**
     * Device breakdown across Mobile, Desktop, and Tablet visitors.
     *
     * @return list<array{device: string, label: string, views: int, share: float}>
     */
    public function deviceBreakdown(DateRange $range): array
    {
        return $this->remember('device_breakdown', $range, function () use ($range) {
            $rows = $range->apply(
                DB::table('analytics_events')
                    ->where('name', 'page_view')
                    ->groupBy('device_type')
                    ->select([
                        DB::raw("COALESCE(device_type, 'desktop') as device_type"),
                        DB::raw('COUNT(*) as views'),
                    ]),
                'analytics_events.created_at'
            )->get()->keyBy('device_type');

            $total = max(1, (int) $rows->sum('views'));
            $devices = ['mobile', 'desktop', 'tablet'];

            return array_map(function (string $device) use ($rows, $total) {
                $views = (int) ($rows->get($device)->views ?? 0);

                return [
                    'device' => $device,
                    'label' => __('naqsha.admin.analytics.device_'.$device),
                    'views' => $views,
                    'share' => round($views / $total * 100, 1),
                ];
            }, $devices);
        });
    }

    /**
     * @return array{page_views: int, clicks: int, unique_visitors: int, sessions: int, new_visitors: int, returning_visitors: int}
     */
    protected function rawTrafficCounts(DateRange $range): array
    {
        $rows = $range->apply(
            DB::table('analytics_events')
                ->whereIn('name', ['page_view', 'click'])
                ->select(['name', 'visitor_id', 'session_id', 'is_returning']),
            'analytics_events.created_at'
        )->get();

        $views = 0;
        $clicks = 0;
        $sessions = [];
        $visitorReturning = [];

        foreach ($rows as $row) {
            if ($row->name === 'page_view') {
                $views++;
                if ($row->session_id) {
                    $sessions[$row->session_id] = true;
                }
                $vid = $row->visitor_id ?: $row->session_id;
                if ($vid) {
                    $visitorReturning[$vid] = ($visitorReturning[$vid] ?? false) || (bool) $row->is_returning;
                }
            } elseif ($row->name === 'click') {
                $clicks++;
            }
        }

        $returning = 0;
        $new = 0;
        foreach ($visitorReturning as $isReturning) {
            if ($isReturning) {
                $returning++;
            } else {
                $new++;
            }
        }

        return [
            'page_views' => $views,
            'clicks' => $clicks,
            'unique_visitors' => count($visitorReturning),
            'sessions' => count($sessions),
            'new_visitors' => $new,
            'returning_visitors' => $returning,
        ];
    }

    protected function percentDelta(float|int $current, float|int $previous): ?float
    {
        if ($previous <= 0) {
            return $current > 0 ? 100.0 : 0.0;
        }

        return round((($current - $previous) / $previous) * 100, 1);
    }
}
