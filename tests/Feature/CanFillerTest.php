<?php

namespace Tests\Feature;

use App\Enums\SelectionSource;
use App\Livewire\Storefront\CanFiller;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Services\Orders\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Collection;
use Livewire\Livewire;
use Tests\TestCase;

/** Step two: sets and the free picker on one screen, filling a can already in the cart. */
class CanFillerTest extends TestCase
{
    use RefreshDatabase;

    /** @return array{0: Product, 1: string} */
    protected function cannedLine(int $capacity = 4, int $quantity = 1, int $stock = 20): array
    {
        $can = Product::factory()->can($capacity)->withStock($stock)->create();
        $lineId = app(Cart::class)->addCan($can, $quantity);

        return [$can, $lineId];
    }

    protected function setFor(Product $can, Collection $items, float $discount = 10): RecommendationSet
    {
        return RecommendationSet::factory()->withItems($items)->create([
            'can_product_id' => $can->id,
            'discount_percent' => $discount,
        ]);
    }

    public function test_an_unknown_line_is_not_found(): void
    {
        Livewire::test(CanFiller::class, ['line' => 'nope'])->assertStatus(404);
    }

    public function test_the_sets_and_the_picker_are_on_the_same_screen(): void
    {
        [$can, $line] = $this->cannedLine();
        $items = Product::factory()->count(2)->withStock(30)->create();
        $this->setFor($can, $items);

        $loose = Product::factory()->withStock(30)->create(['name_ar' => 'صنف حر']);

        Livewire::test(CanFiller::class, ['line' => $line])
            ->assertSee('مجموعة تجريبية')
            ->assertSee(__('naqsha.builder.or_pick_items'))
            // Every pickable item is listed alongside the sets, not behind them.
            ->assertSee($loose->name_ar);
    }

    public function test_a_can_with_no_sets_just_shows_the_picker(): void
    {
        [, $line] = $this->cannedLine();
        Product::factory()->count(2)->withStock(30)->create();

        Livewire::test(CanFiller::class, ['line' => $line])
            ->assertSee(__('naqsha.builder.pick_items'))
            ->assertDontSee(__('naqsha.builder.or_pick_items'));
    }

    public function test_applying_a_set_fills_the_can_and_earns_the_bundle_discount(): void
    {
        [$can, $line] = $this->cannedLine();
        $items = Product::factory()->count(3)->withStock(30)->create();
        $set = $this->setFor($can, $items, discount: 10);

        $component = Livewire::test(CanFiller::class, ['line' => $line])->call('applySet', $set->id);

        $this->assertSame(SelectionSource::SetAccepted, $component->instance()->source);
        $this->assertSame(3, $component->instance()->usedCapacity);
        $this->assertEqualsWithDelta(
            $component->instance()->subtotal * 0.1,
            $component->instance()->discount,
            0.01,
        );
    }

    public function test_applying_a_set_writes_it_straight_to_the_cart(): void
    {
        [$can, $line] = $this->cannedLine();
        $items = Product::factory()->count(3)->withStock(30)->create();
        $set = $this->setFor($can, $items);

        Livewire::test(CanFiller::class, ['line' => $line])->call('applySet', $set->id);

        // Nothing is held in the component: leaving the page cannot lose the work.
        $stored = app(Cart::class)->line($line);

        $this->assertSame(3, $stored->itemCount());
        $this->assertSame(SelectionSource::SetAccepted, $stored->source);
        $this->assertSame($set->id, $stored->set->id);
    }

    public function test_editing_an_applied_set_drops_the_discount(): void
    {
        [$can, $line] = $this->cannedLine();
        $items = Product::factory()->count(3)->withStock(30)->create();
        $set = $this->setFor($can, $items, discount: 10);

        $component = Livewire::test(CanFiller::class, ['line' => $line])
            ->call('applySet', $set->id)
            ->call('removeItem', $items->first()->id);

        $this->assertSame(SelectionSource::SetCustomized, $component->instance()->source);
        $this->assertSame(0.0, $component->instance()->discount);
        $this->assertSame(SelectionSource::SetCustomized, app(Cart::class)->line($line)->source);
    }

    public function test_picking_items_by_hand_writes_them_to_the_cart(): void
    {
        [, $line] = $this->cannedLine(capacity: 3);
        $items = Product::factory()->count(2)->withStock(30)->create();

        Livewire::test(CanFiller::class, ['line' => $line])
            ->call('addItem', $items[0]->id)
            ->call('addItem', $items[1]->id);

        $stored = app(Cart::class)->line($line);

        $this->assertSame(2, $stored->itemCount());
        $this->assertSame(SelectionSource::Custom, $stored->source);
    }

    public function test_the_picker_never_exceeds_the_can_capacity(): void
    {
        [, $line] = $this->cannedLine(capacity: 2);
        $items = Product::factory()->count(4)->withStock(30)->create();

        $component = Livewire::test(CanFiller::class, ['line' => $line]);

        foreach ($items as $item) {
            $component->call('addItem', $item->id);
        }

        $this->assertSame(2, $component->instance()->usedCapacity);
        $component->assertSet('notice', __('naqsha.builder.can_full'));
    }

    public function test_an_item_is_added_at_its_minimum_order_quantity(): void
    {
        [, $line] = $this->cannedLine(capacity: 4);
        $item = Product::factory()->minOrder(3)->withStock(30)->create();

        $component = Livewire::test(CanFiller::class, ['line' => $line])->call('addItem', $item->id);

        $this->assertSame(3, $component->instance()->selected[$item->id]);
        $component->assertSet('notice', __('naqsha.catalog.min_order_applied', ['count' => 3]));
    }

    public function test_a_minimum_that_cannot_fit_the_can_blocks_the_item(): void
    {
        [, $line] = $this->cannedLine(capacity: 2);
        $item = Product::factory()->minOrder(5)->withStock(30)->create();

        $component = Livewire::test(CanFiller::class, ['line' => $line])->call('addItem', $item->id);

        $this->assertSame([], $component->instance()->selected);
        $component->assertSet('notice', __('naqsha.catalog.min_order', ['count' => 5]));
    }

    public function test_a_higher_can_quantity_lowers_the_per_can_minimum(): void
    {
        [, $line] = $this->cannedLine(capacity: 4, stock: 40);
        $item = Product::factory()->minOrder(4)->withStock(60)->create();

        $component = Livewire::test(CanFiller::class, ['line' => $line])
            ->call('incrementQuantity')
            ->call('addItem', $item->id);

        // Two cans × two pieces each already meets a minimum of four.
        $this->assertSame(2, $component->instance()->selected[$item->id]);
    }

    public function test_changing_the_can_quantity_updates_the_cart_line(): void
    {
        [, $line] = $this->cannedLine(capacity: 4, quantity: 1, stock: 40);

        Livewire::test(CanFiller::class, ['line' => $line])->call('incrementQuantity');

        $this->assertSame(2, app(Cart::class)->line($line)->quantity);
    }

    public function test_emptying_the_can_clears_the_set_and_the_cart_line(): void
    {
        [$can, $line] = $this->cannedLine();
        $items = Product::factory()->count(3)->withStock(30)->create();
        $set = $this->setFor($can, $items);

        Livewire::test(CanFiller::class, ['line' => $line])
            ->call('applySet', $set->id)
            ->call('clearSelection')
            ->assertSet('selectedSetId', null);

        $stored = app(Cart::class)->line($line);

        $this->assertTrue($stored->isEmpty());
        $this->assertNull($stored->set);
    }

    public function test_reopening_a_filled_line_restores_what_was_chosen(): void
    {
        [$can, $line] = $this->cannedLine();
        $items = Product::factory()->count(3)->withStock(30)->create();
        $set = $this->setFor($can, $items);

        Livewire::test(CanFiller::class, ['line' => $line])->call('applySet', $set->id);

        $reopened = Livewire::test(CanFiller::class, ['line' => $line]);

        $this->assertSame(3, $reopened->instance()->usedCapacity);
        $this->assertSame($set->id, $reopened->instance()->selectedSetId);
        // Still counts as accepted, so the discount survives a round trip through the cart.
        $this->assertSame(SelectionSource::SetAccepted, $reopened->instance()->source);
    }

    public function test_finishing_returns_to_the_cart(): void
    {
        [, $line] = $this->cannedLine();
        $item = Product::factory()->withStock(30)->create();

        Livewire::test(CanFiller::class, ['line' => $line])
            ->call('addItem', $item->id)
            ->call('done')
            ->assertRedirect(route('storefront.cart'));
    }

    public function test_removing_the_can_takes_it_out_of_the_cart(): void
    {
        [, $line] = $this->cannedLine();

        Livewire::test(CanFiller::class, ['line' => $line])
            ->call('removeLine')
            ->assertRedirect(route('storefront.home'));

        $this->assertTrue(app(Cart::class)->isEmpty());
    }

    public function test_a_set_whose_items_are_out_of_stock_is_not_offered(): void
    {
        [$can, $line] = $this->cannedLine();
        $available = Product::factory()->count(2)->withStock(30)->create();
        $soldOut = Product::factory()->create(['name_ar' => 'غير متوفر']);

        $this->setFor($can, $available->concat([$soldOut]));

        Livewire::test(CanFiller::class, ['line' => $line])
            ->assertDontSee('مجموعة تجريبية');
    }
}
