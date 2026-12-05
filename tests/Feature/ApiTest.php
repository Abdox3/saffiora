<?php

namespace Tests\Feature;

use App\Enums\SelectionSource;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\RecommendationSet;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_bootstrap_returns_both_locales_with_their_directions(): void
    {
        $this->getJson('/api/v1/bootstrap')
            ->assertOk()
            ->assertJsonPath('default_locale', 'ar')
            ->assertJsonPath('locales.0.code', 'ar')
            ->assertJsonPath('locales.0.direction', 'rtl')
            ->assertJsonPath('locales.1.code', 'en')
            ->assertJsonPath('locales.1.direction', 'ltr');
    }

    public function test_the_catalogue_is_localized_by_the_requested_locale(): void
    {
        $can = Product::factory()->can(3)->withStock(10)->create([
            'name_ar' => 'علبة كبيرة',
            'name_en' => 'Large can',
        ]);

        $this->getJson('/api/v1/cans')->assertJsonPath('data.0.name', 'علبة كبيرة');
        $this->getJson('/api/v1/cans?locale=en')->assertJsonPath('data.0.name', 'Large can');
        $this->getJson('/api/v1/cans', ['X-Naqsha-Locale' => 'en'])->assertJsonPath('data.0.name', 'Large can');

        $this->assertSame($can->slug, $this->getJson('/api/v1/cans')->json('data.0.slug'));
    }

    public function test_a_can_detail_only_offers_sets_that_are_fully_in_stock(): void
    {
        $can = Product::factory()->can(3)->withStock(10)->create();
        $stocked = Product::factory()->count(2)->withStock(30)->create();
        $soldOut = Product::factory()->create();

        RecommendationSet::factory()->withItems($stocked)->create([
            'can_product_id' => $can->id,
            'name_ar' => 'متوفرة',
        ]);
        RecommendationSet::factory()->withItems($stocked->concat([$soldOut]))->create([
            'can_product_id' => $can->id,
            'name_ar' => 'ناقصة',
        ]);

        $response = $this->getJson("/api/v1/cans/{$can->slug}")->assertOk();

        $this->assertCount(1, $response->json('recommendation_sets'));
        $this->assertSame('متوفرة', $response->json('recommendation_sets.0.name'));
    }

    protected function orderPayload(Product $can, $items, array $overrides = []): array
    {
        return array_merge([
            'customer_name' => 'سامر الحلبي',
            'customer_phone' => '0912345678',
            'delivery_zone_id' => DeliveryZone::factory()->create(['base_fee' => 15000])->id,
            'address_line' => 'حلب، الفرقان، شارع 3',
            'payment_method' => 'cash_on_delivery',
            'lines' => [[
                'can_product_id' => $can->id,
                'quantity' => 2,
                'items' => collect($items)->map(fn (Product $p) => [
                    'product_id' => $p->id,
                    'quantity' => 1,
                ])->all(),
            ]],
        ], $overrides);
    }

    public function test_an_order_is_priced_from_the_catalogue_not_the_request(): void
    {
        $can = Product::factory()->can(3)->withStock(10)->create(['price' => 100000]);
        $items = Product::factory()->count(2)->withStock(30)->create(['price' => 50000]);

        $payload = $this->orderPayload($can, $items);
        // A tampered client cannot dictate its own price.
        $payload['lines'][0]['unit_price'] = 1;
        $payload['total'] = 1;

        $response = $this->postJson('/api/v1/orders', $payload)->assertCreated();

        // (100000 + 50000 + 50000) × 2 cans + 15000 delivery
        $this->assertEquals(415000, $response->json('data.total'));
    }

    public function test_an_order_cannot_overfill_a_can(): void
    {
        $can = Product::factory()->can(2)->withStock(10)->create();
        $items = Product::factory()->count(3)->withStock(30)->create();

        $this->postJson('/api/v1/orders', $this->orderPayload($can, $items))
            ->assertStatus(422)
            ->assertJsonValidationErrors('lines.0.items');

        $this->assertSame(0, Order::count());
    }

    public function test_an_order_cannot_exceed_available_stock(): void
    {
        $can = Product::factory()->can(3)->withStock(1)->create();
        $items = Product::factory()->count(2)->withStock(30)->create();

        $this->postJson('/api/v1/orders', $this->orderPayload($can, $items))
            ->assertStatus(422);
    }

    public function test_set_acceptance_is_recomputed_from_what_was_ordered(): void
    {
        $can = Product::factory()->can(3)->withStock(10)->create();
        $items = Product::factory()->count(2)->withStock(30)->create();
        $set = RecommendationSet::factory()->withItems($items)->create([
            'can_product_id' => $can->id,
            'discount_percent' => 10,
        ]);

        $payload = $this->orderPayload($can, $items);
        $payload['lines'][0]['recommendation_set_id'] = $set->id;

        $this->postJson('/api/v1/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.cans.0.selection_source', SelectionSource::SetAccepted->value);

        // Claiming a set while ordering something else earns no bundle discount.
        $extra = Product::factory()->withStock(30)->create();
        $payload = $this->orderPayload($can, $items->concat([$extra]));
        $payload['lines'][0]['recommendation_set_id'] = $set->id;

        $can->canSpec->update(['max_hospitality_items' => 5]);

        $this->postJson('/api/v1/orders', $payload)
            ->assertCreated()
            ->assertJsonPath('data.cans.0.selection_source', SelectionSource::SetCustomized->value)
            ->assertJsonPath('data.discount_total', 0);
    }

    public function test_an_order_lookup_requires_the_phone_number_that_placed_it(): void
    {
        $can = Product::factory()->can(3)->withStock(10)->create();
        $items = Product::factory()->count(2)->withStock(30)->create();

        $number = $this->postJson('/api/v1/orders', $this->orderPayload($can, $items))
            ->json('data.order_number');

        $this->getJson("/api/v1/orders/{$number}?phone=0912345678")->assertOk();
        $this->getJson("/api/v1/orders/{$number}?phone=0999999999")->assertNotFound();
    }

    public function test_the_app_can_post_funnel_events(): void
    {
        $this->postJson('/api/v1/events', [
            'events' => [
                ['name' => 'can_viewed', 'properties' => ['source' => 'app']],
                ['name' => 'set_accepted'],
            ],
        ], ['X-Naqsha-Session' => 'device-1'])->assertStatus(202);

        $this->assertDatabaseCount('analytics_events', 2);
        $this->assertDatabaseHas('analytics_events', ['name' => 'set_accepted', 'channel' => 'app']);
    }
}
