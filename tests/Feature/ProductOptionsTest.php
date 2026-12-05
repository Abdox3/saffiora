<?php

namespace Tests\Feature;

use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\Home;
use App\Livewire\Storefront\ProductPage;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductOptionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_a_product_with_options_opens_and_keeps_one_price(): void
    {
        $product = Product::factory()->regular()->withSizes()->withStock(10)->create(['price' => 300000]);

        Livewire::test(ProductPage::class, ['slug' => $product->slug])
            ->assertOk()
            ->assertSee('100 مل')
            ->call('selectOption', 0, 1)
            ->assertSet('selectedOptions', [1])
            ->assertSet('subtotal', 300000.0);
    }

    public function test_the_chosen_option_travels_with_the_order_at_the_product_price(): void
    {
        $product = Product::factory()->regular()->withSizes()->withStock(10)->create(['price' => 300000]);
        $zone = DeliveryZone::factory()->create(['base_fee' => 15000]);

        Livewire::test(ProductPage::class, ['slug' => $product->slug])
            ->call('selectOption', 0, 1)
            ->call('addToCart');

        $this->assertSame(['الحجم' => '100 مل'], app(Cart::class)->lines()->sole()->customFields);

        Livewire::test(CheckoutPage::class)
            ->set('customer_name', 'ليلى الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $item = Order::sole()->items()->sole();
        $this->assertEquals(300000, $item->unit_price);
        $this->assertSame(['الحجم' => '100 مل'], $item->custom_fields);
        $this->assertEquals(315000, Order::sole()->total);
    }

    public function test_quick_add_sends_a_product_with_options_to_its_page_to_choose(): void
    {
        $product = Product::factory()->regular()->withSizes()->withStock(10)->create();

        Livewire::test(Home::class)
            ->call('addToCart', $product->id)
            ->assertRedirect(route('storefront.product', $product->slug));

        $this->assertTrue(app(Cart::class)->isEmpty());
    }
}
