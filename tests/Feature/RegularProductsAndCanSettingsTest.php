<?php

namespace Tests\Feature;

use App\Livewire\Storefront\Home;
use App\Models\AppSetting;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Services\Orders\Cart;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RegularProductsAndCanSettingsTest extends TestCase
{
    use RefreshDatabase;

    public function test_can_retrieve_regular_products_from_api(): void
    {
        $regular = Product::factory()->regular()->withStock(10)->withCustomFields()->create([
            'name_ar' => 'منتج نقشة المميز',
            'name_en' => 'Naqsha Special Product',
        ]);

        $this->getJson('/api/v1/products')
            ->assertOk()
            ->assertJsonCount(1, 'data')
            ->assertJsonPath('data.0.slug', $regular->slug)
            ->assertJsonPath('data.0.type', 'regular')
            ->assertJsonPath('data.0.custom_fields.0.key', 'custom_name');

        $this->getJson("/api/v1/products/{$regular->slug}")
            ->assertOk()
            ->assertJsonPath('data.name', 'منتج نقشة المميز');
    }

    public function test_can_order_regular_product_with_custom_fields(): void
    {
        $zone = DeliveryZone::factory()->create(['base_fee' => 5000]);
        $product = Product::factory()->regular()->withStock(10)->withCustomFields()->create([
            'price' => 50000,
        ]);

        $payload = [
            'customer_name' => 'سامر الأحمد',
            'customer_phone' => '0991234567',
            'fulfillment_type' => 'delivery',
            'delivery_zone_id' => $zone->id,
            'address_line' => 'دمشق - المزة',
            'payment_method' => 'cash_on_delivery',
            'lines' => [
                [
                    'product_id' => $product->id,
                    'quantity' => 2,
                    'custom_fields' => [
                        'custom_name' => 'نور وأحمد',
                    ],
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload)->assertCreated();

        $order = Order::with('items')->latest()->first();
        $this->assertNotNull($order);
        $this->assertSame('سامر الأحمد', $order->customer_name);
        $this->assertEquals(105000, $order->total); // 50000 * 2 + 5000

        $item = $order->items->first();
        $this->assertSame($product->id, $item->product_id);
        $this->assertSame(['custom_name' => 'نور وأحمد'], $item->custom_fields);
    }

    public function test_can_order_can_without_items(): void
    {
        $zone = DeliveryZone::factory()->create(['base_fee' => 3000]);
        $can = Product::factory()->can(4)->withStock(5)->create(['price' => 100000]);

        $payload = [
            'customer_name' => 'رامي العلي',
            'customer_phone' => '0991234567',
            'fulfillment_type' => 'delivery',
            'delivery_zone_id' => $zone->id,
            'address_line' => 'دمشق - أبو رمانة',
            'payment_method' => 'cash_on_delivery',
            'lines' => [
                [
                    'can_product_id' => $can->id,
                    'quantity' => 1,
                    'items' => [],
                ],
            ],
        ];

        $response = $this->postJson('/api/v1/orders', $payload)->assertCreated();

        $order = Order::with('items')->latest()->first();
        $this->assertNotNull($order);
        $this->assertEquals(103000, $order->total);
        $this->assertCount(1, $order->items);
    }

    public function test_can_items_enabled_toggle_disables_items_endpoint(): void
    {
        Product::factory()->count(3)->create(); // hospitality items

        $this->assertTrue(AppSetting::isCanItemsEnabled());
        $this->getJson('/api/v1/items')->assertOk()->assertJsonCount(3, 'data');

        AppSetting::set('can_items_enabled', false);
        $this->assertFalse(AppSetting::isCanItemsEnabled());

        $this->getJson('/api/v1/items')->assertOk()->assertJsonCount(0, 'data');
        $this->getJson('/api/v1/bootstrap')->assertJsonPath('can_items_enabled', false);
    }

    public function test_product_stock_scarcity_badge_when_less_than_100_pieces(): void
    {
        // 1 piece: تبقى قطعة واحدة فقط
        $this->assertSame('تبقى قطعة واحدة فقط', Locale::formatRemainingStock(1, 'ar'));

        // 2 pieces: تبقى قطعتان فقط
        $this->assertSame('تبقى قطعتان فقط', Locale::formatRemainingStock(2, 'ar'));

        // 3-10 pieces: تبقى X قطع فقط
        $this->assertSame('تبقى 3 قطع فقط', Locale::formatRemainingStock(3, 'ar'));
        $this->assertSame('تبقى 7 قطع فقط', Locale::formatRemainingStock(7, 'ar'));
        $this->assertSame('تبقى 10 قطع فقط', Locale::formatRemainingStock(10, 'ar'));

        // 11-100 pieces: تبقى X قطعة فقط
        $this->assertSame('تبقى 11 قطعة فقط', Locale::formatRemainingStock(11, 'ar'));
        $this->assertSame('تبقى 25 قطعة فقط', Locale::formatRemainingStock(25, 'ar'));
        $this->assertSame('تبقى 99 قطعة فقط', Locale::formatRemainingStock(99, 'ar'));

        $product = Product::factory()->regular()->withStock(25)->create([
            'show_stock_left' => true,
        ]);

        $this->assertTrue($product->isLowStock(100));
        $this->assertTrue($product->shouldShowStockLeft());
        $this->assertSame('تبقى 25 قطعة فقط', $product->remainingStockLabel('ar'));

        $this->getJson("/api/v1/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.show_stock_left', true)
            ->assertJsonPath('data.stock_warning.is_low_stock', true)
            ->assertJsonPath('data.stock_warning.remaining_quantity', 25)
            ->assertJsonPath('data.stock_warning.badge_ar', '🔥 تبقى 25 قطعة فقط');

        // When show_stock_left is toggled off
        $product->update(['show_stock_left' => false]);
        $this->assertFalse($product->shouldShowStockLeft());

        $this->getJson("/api/v1/products/{$product->slug}")
            ->assertOk()
            ->assertJsonPath('data.show_stock_left', false)
            ->assertJsonMissingPath('data.stock_warning');
    }

    public function test_cans_enabled_toggle_disables_and_restores_cans(): void
    {
        // By default cans_enabled is false for regular ecommerce mode
        $this->assertFalse(AppSetting::isCansEnabled());
        $this->getJson('/api/v1/bootstrap')->assertJsonPath('cans_enabled', false);

        // Turn on cans
        AppSetting::set('cans_enabled', true);
        $this->assertTrue(AppSetting::isCansEnabled());
        $this->getJson('/api/v1/bootstrap')->assertJsonPath('cans_enabled', true);

        // Turn off cans again
        AppSetting::set('cans_enabled', false);
        $this->assertFalse(AppSetting::isCansEnabled());
        $this->getJson('/api/v1/bootstrap')->assertJsonPath('cans_enabled', false);
    }

    public function test_can_quick_add_regular_product_from_home_page(): void
    {
        $product = Product::factory()->regular()->withStock(5)->create([
            'name_ar' => 'عطر المسك الملكي',
            'name_en' => 'Royal Musk Fragrance',
            'price' => 250000,
        ]);

        Livewire::test(Home::class)
            ->call('addToCart', $product->id)
            ->assertDispatched('cart-updated', count: 1)
            ->assertDispatched('naqsha-toast')
            ->assertSet('justAddedId', $product->id);

        $cart = app(Cart::class);
        $this->assertSame(1, $cart->count());
        $this->assertSame($product->id, $cart->lines()->first()->can->id);
    }
}
