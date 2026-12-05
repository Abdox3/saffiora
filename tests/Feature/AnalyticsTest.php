<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\SelectionSource;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Analytics\DateRange;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\CartLine;
use App\Services\Orders\OrderPlacementService;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Tests\TestCase;

class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function order(Product $can, Collection $items, SelectionSource $source, int $quantity = 1)
    {
        $line = new CartLine(
            id: uniqid(),
            can: $can,
            quantity: $quantity,
            items: $items->map(fn (Product $p) => ['product' => $p, 'quantity' => 1]),
            source: $source,
        );

        return app(OrderPlacementService::class)->place(collect([$line]), [
            'customer_name' => 'سامر',
            'customer_phone' => '0912345678',
            'delivery_zone_id' => DeliveryZone::factory()->create(['base_fee' => 10000])->id,
            'address_line' => 'حلب',
            'payment_method' => 'cash_on_delivery',
        ]);
    }

    public function test_best_sellers_are_ranked_by_units_sold(): void
    {
        $popular = Product::factory()->can(3)->withStock(50)->create(['name_ar' => 'الأكثر']);
        $rare = Product::factory()->can(3)->withStock(50)->create(['name_ar' => 'الأقل']);
        $items = Product::factory()->count(2)->withStock(100)->create();

        $this->order($popular, $items, SelectionSource::Custom, quantity: 5);
        $this->order($rare, $items, SelectionSource::Custom, quantity: 1);

        $ranked = app(AnalyticsQueries::class)->bestSelling(ProductType::Can, DateRange::make('last_30_days'));

        $this->assertSame('الأكثر', $ranked->first()->name_ar);
        $this->assertEquals(5, $ranked->first()->units);
    }

    public function test_cancelled_orders_are_excluded_from_the_numbers(): void
    {
        $can = Product::factory()->can(3)->withStock(50)->create();
        $items = Product::factory()->count(2)->withStock(100)->create();

        $this->order($can, $items, SelectionSource::Custom, quantity: 2);
        $cancelled = $this->order($can, $items, SelectionSource::Custom, quantity: 3);

        app(OrderWorkflowService::class)->cancel($cancelled, 'اختبار');

        $averages = app(AnalyticsQueries::class)->averages(DateRange::make('last_30_days'));

        $this->assertSame(1, $averages['orders']);
    }

    public function test_set_adoption_splits_accepted_customized_and_custom(): void
    {
        $can = Product::factory()->can(3)->withStock(50)->create();
        $items = Product::factory()->count(2)->withStock(100)->create();

        $this->order($can, $items, SelectionSource::SetAccepted);
        $this->order($can, $items, SelectionSource::SetAccepted);
        $this->order($can, $items, SelectionSource::SetCustomized);
        $this->order($can, $items, SelectionSource::Custom);

        $adoption = app(AnalyticsQueries::class)->setAdoption(DateRange::make('last_30_days'));

        $this->assertSame(2, $adoption[SelectionSource::SetAccepted->value]['count']);
        $this->assertSame(50.0, $adoption[SelectionSource::SetAccepted->value]['share']);
        $this->assertSame(25.0, $adoption[SelectionSource::SetCustomized->value]['share']);
        $this->assertSame(25.0, $adoption[SelectionSource::Custom->value]['share']);
    }

    public function test_item_pairings_count_items_chosen_together_in_one_can(): void
    {
        $can = Product::factory()->can(3)->withStock(50)->create();
        $a = Product::factory()->withStock(100)->create(['name_ar' => 'أ']);
        $b = Product::factory()->withStock(100)->create(['name_ar' => 'ب']);
        $c = Product::factory()->withStock(100)->create(['name_ar' => 'ج']);

        $this->order($can, collect([$a, $b]), SelectionSource::Custom);
        $this->order($can, collect([$a, $b]), SelectionSource::Custom);
        $this->order($can, collect([$a, $c]), SelectionSource::Custom);

        $pairings = app(AnalyticsQueries::class)->itemPairings(DateRange::make('last_30_days'));

        $this->assertEquals(2, $pairings->first()->occurrences);
    }

    public function test_the_funnel_counts_distinct_sessions_per_step(): void
    {
        $recorder = app(AnalyticsRecorder::class);

        foreach (['s1', 's2', 's3'] as $session) {
            $recorder->record('can_viewed', ['session_id' => $session]);
        }

        $recorder->record('can_selected', ['session_id' => 's1']);
        $recorder->record('can_selected', ['session_id' => 's2']);
        $recorder->record('order_placed', ['session_id' => 's1']);

        $funnel = collect(app(AnalyticsQueries::class)->funnel(DateRange::make('last_30_days')))
            ->keyBy('step');

        $this->assertSame(3, $funnel['can_viewed']['sessions']);
        $this->assertSame(2, $funnel['can_selected']['sessions']);
        $this->assertSame(1, $funnel['order_placed']['sessions']);
        $this->assertEqualsWithDelta(33.3, $funnel['can_selected']['drop_off'], 0.1);
    }

    public function test_gross_margin_uses_the_cost_snapshotted_at_sale_time(): void
    {
        $can = Product::factory()->can(3)->create();
        $item = Product::factory()->create();

        $inventory = app(InventoryService::class);
        $inventory->restock($can, 50, 40000, 'افتتاحي');
        $inventory->restock($item, 50, 10000, 'افتتاحي');

        $can->update(['price' => 100000]);
        $item->update(['price' => 30000]);

        $this->order($can->fresh(), collect([$item->fresh()]), SelectionSource::Custom, quantity: 2);

        // A later cost increase must not rewrite the margin on an order already placed.
        $inventory->restock($can, 10, 90000, 'دفعة أغلى');

        $margin = app(AnalyticsQueries::class)->grossMargin(DateRange::make('last_30_days'));

        // Revenue (100000 + 30000) × 2 = 260000; cost (40000 + 10000) × 2 = 100000.
        $this->assertEqualsWithDelta(260000, $margin['revenue'], 0.01);
        $this->assertEqualsWithDelta(100000, $margin['cogs'], 0.01);
        $this->assertEqualsWithDelta(160000, $margin['margin'], 0.01);
        $this->assertEqualsWithDelta(61.5, $margin['margin_percent'], 0.1);
    }

    public function test_the_payment_split_is_reported_per_method(): void
    {
        $can = Product::factory()->can(3)->withStock(50)->create();
        $items = Product::factory()->count(1)->withStock(100)->create();

        $this->order($can, $items, SelectionSource::Custom);

        $split = app(AnalyticsQueries::class)->paymentSplit(DateRange::make('last_30_days'));

        $this->assertSame('cash_on_delivery', $split->first()->payment_method);
        $this->assertEquals(1, $split->first()->orders_count);
    }

    public function test_orders_are_grouped_by_delivery_zone(): void
    {
        $can = Product::factory()->can(3)->withStock(50)->create();
        $items = Product::factory()->count(1)->withStock(100)->create();

        $this->order($can, $items, SelectionSource::Custom);
        $this->order($can, $items, SelectionSource::Custom);

        $zones = app(AnalyticsQueries::class)->ordersByZone(DateRange::make('last_30_days'));

        $this->assertSame(2, $zones->count());
    }
}
