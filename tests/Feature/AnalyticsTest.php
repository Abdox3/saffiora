<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Enums\SelectionSource;
use App\Filament\Pages\Analytics;
use App\Models\AnalyticsEvent;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\User;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Analytics\DateRange;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\CartLine;
use App\Services\Orders\OrderPlacementService;
use App\Services\Orders\OrderWorkflowService;
use App\Support\Roles;
use App\Support\VisitorContext;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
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

    public function test_storefront_visits_track_referrer_device_and_returning_visitors(): void
    {
        // First visit from Instagram on mobile
        $this->withHeader('Referer', 'https://l.instagram.com/?u=https://saffiora.com')
            ->withHeader('User-Agent', 'Mozilla/5.0 (iPhone; CPU iPhone OS 17_0 like Mac OS X) Mobile/15E148')
            ->get('/')
            ->assertOk()
            ->assertCookie(VisitorContext::VISITOR_COOKIE);

        // Returning visitor (first seen 2 days ago) from Google on desktop
        $this->withCookie(VisitorContext::VISITOR_COOKIE, 'visitor-returning-1')
            ->withCookie(VisitorContext::FIRST_SEEN_COOKIE, (string) now()->subDays(2)->timestamp)
            ->withHeader('Referer', 'https://www.google.com/search?q=saffiora')
            ->withHeader('User-Agent', 'Mozilla/5.0 (Macintosh; Intel Mac OS X 10_15_7)')
            ->get('/')
            ->assertOk();

        // Click beacon
        $this->withCookie(VisitorContext::VISITOR_COOKIE, 'visitor-returning-1')
            ->withCookie(VisitorContext::FIRST_SEEN_COOKIE, (string) now()->subDays(2)->timestamp)
            ->post('/analytics/click', [
                'target' => 'Damask Rose',
                'path' => '/',
                'href' => '/products/damask-rose',
            ])
            ->assertNoContent();

        $queries = app(AnalyticsQueries::class);
        $range = DateRange::make('last_7_days');

        $overview = $queries->trafficOverview($range);
        $this->assertSame(2, $overview['page_views']);
        $this->assertSame(1, $overview['clicks']);
        $this->assertSame(2, $overview['unique_visitors']);
        $this->assertSame(1, $overview['new_visitors']);
        $this->assertSame(1, $overview['returning_visitors']);
        $this->assertSame(50.0, $overview['returning_rate']);

        $sources = collect($queries->trafficSources($range))->pluck('label')->all();
        $this->assertContains('Instagram', $sources);
        $this->assertContains('Google', $sources);

        $topClicks = $queries->topClicks($range);
        $this->assertSame('Damask Rose', $topClicks[0]['target']);
        $this->assertSame(1, $topClicks[0]['clicks']);
    }

    public function test_custom_and_past_year_date_ranges_filter_traffic_accurately(): void
    {
        AnalyticsEvent::create([
            'name' => 'page_view',
            'visitor_id' => 'v-old',
            'session_id' => 's-old',
            'path' => '/products/damask-rose',
            'created_at' => now()->subMonths(6),
            'updated_at' => now()->subMonths(6),
        ]);

        AnalyticsEvent::create([
            'name' => 'page_view',
            'visitor_id' => 'v-recent',
            'session_id' => 's-recent',
            'path' => '/',
            'created_at' => now()->subDays(2),
            'updated_at' => now()->subDays(2),
        ]);

        $queries = app(AnalyticsQueries::class);

        $this->assertSame(1, $queries->trafficOverview(DateRange::make('last_7_days'))['page_views']);
        $this->assertSame(2, $queries->trafficOverview(DateRange::make('last_year'))['page_views']);

        $custom = DateRange::make(
            'custom',
            now()->subMonths(7)->toDateString(),
            now()->subMonths(5)->toDateString(),
        );
        $this->assertSame(1, $queries->trafficOverview($custom)['page_views']);

        Role::findOrCreate(Roles::ADMIN, 'web');
        $admin = User::factory()->create(['is_active' => true])->syncRoles([Roles::ADMIN]);
        $this->actingAs($admin);

        Livewire::test(Analytics::class)
            ->call('setRange', 'last_year')
            ->assertSet('range', 'last_year')
            ->call('setRange', 'custom')
            ->set('customFrom', now()->subMonths(7)->toDateString())
            ->set('customTo', now()->subMonths(5)->toDateString())
            ->assertOk();
    }
}
