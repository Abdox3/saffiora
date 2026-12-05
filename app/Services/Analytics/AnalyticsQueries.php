<?php

namespace App\Services\Analytics;

use App\Enums\OrderStatus;
use App\Enums\ProductType;
use App\Enums\SelectionSource;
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
            foreach (['best_selling', 'set_adoption', 'pairings', 'averages', 'zones', 'payment_split', 'funnel', 'gross_margin'] as $metric) {
                Cache::forget($range->cacheKey($metric.'.can'));
                Cache::forget($range->cacheKey($metric.'.hospitality_item'));
                Cache::forget($range->cacheKey($metric));
            }
        }
    }

    /** @return Collection<int, object{product_id: int, name_ar: string, units: int, revenue: float}> */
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
}
