<?php

namespace Tests\Feature;

use App\Livewire\Storefront\CanPage;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Services\Orders\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/** Step one: the can and how many of it, committed to the cart before anything fills it. */
class CanPageTest extends TestCase
{
    use RefreshDatabase;

    public function test_it_shows_the_can_without_asking_what_goes_inside_yet(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create(['name_ar' => 'علبة كبيرة']);
        $items = Product::factory()->count(2)->withStock(20)->create(['name_ar' => 'صنف داخلي']);
        RecommendationSet::factory()->withItems($items)->create(['can_product_id' => $can->id]);

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->assertSee('علبة كبيرة')
            ->assertSee(__('naqsha.builder.add_can_to_cart'))
            // The items themselves belong to the next step.
            ->assertDontSee('صنف داخلي');
    }

    public function test_it_says_what_the_next_step_holds(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $items = Product::factory()->count(2)->withStock(20)->create();
        RecommendationSet::factory()->withItems($items)->create(['can_product_id' => $can->id]);

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->assertSee(__('naqsha.builder.next_step_with_sets', ['count' => 1]));
    }

    public function test_adding_the_can_puts_an_unfilled_line_in_the_cart(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->call('incrementQuantity')
            ->call('addToCart');

        $line = app(Cart::class)->lines()->sole();

        $this->assertSame($can->id, $line->can->id);
        $this->assertSame(2, $line->quantity);
        $this->assertTrue($line->isEmpty());
    }

    public function test_adding_the_can_leads_straight_to_filling_it(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();

        Livewire::test(CanPage::class, ['slug' => $can->slug])->call('addToCart');

        $line = app(Cart::class)->lines()->sole();

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->call('addToCart')
            ->assertRedirect(route('storefront.fill', ['line' => app(Cart::class)->lines()->last()->id]));

        $this->assertNotNull($line->id);
    }

    public function test_the_quantity_starts_at_the_cans_minimum_order(): void
    {
        $can = Product::factory()->can(4)->minOrder(3)->withStock(10)->create();

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->assertSet('quantity', 3)
            ->call('decrementQuantity')
            ->assertSet('quantity', 3);
    }

    public function test_the_quantity_cannot_exceed_available_stock(): void
    {
        $can = Product::factory()->can(4)->withStock(2)->create();

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->call('incrementQuantity')
            ->assertSet('quantity', 2)
            ->call('incrementQuantity')
            ->assertSet('quantity', 2)
            ->assertSet('notice', __('naqsha.catalog.out_of_stock'));
    }

    public function test_a_can_that_is_out_of_stock_cannot_be_added(): void
    {
        $can = Product::factory()->can(4)->create();

        Livewire::test(CanPage::class, ['slug' => $can->slug])
            ->call('addToCart')
            ->assertSet('notice', __('naqsha.catalog.out_of_stock'));

        $this->assertTrue(app(Cart::class)->isEmpty());
    }
}
