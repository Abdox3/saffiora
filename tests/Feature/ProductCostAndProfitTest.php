<?php

namespace Tests\Feature;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Enums\ProductType;
use App\Http\Resources\ProductResource;
use App\Livewire\Storefront\ProductPage;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\DateRange;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\Cart;
use App\Services\Orders\LineAssembler;
use App\Services\Orders\OrderPlacementService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductCostAndProfitTest extends TestCase
{
    use RefreshDatabase;

    protected function createFragranceWithOptions(): Product
    {
        $product = Product::create([
            'type' => ProductType::Regular,
            'name_ar' => 'عطر سافيورا ملكي',
            'name_en' => 'Saffiora Royal',
            'slug' => 'saffiora-royal',
            'price' => 100000,
            'cost_price' => 45000,
            'is_active' => true,
            'is_unlimited_stock' => true,
            'options' => [
                [
                    'name_ar' => 'الحجم',
                    'name_en' => 'Size',
                    'values' => [
                        ['value_ar' => '50 مل', 'value_en' => '50ml', 'price_delta' => 0, 'cost_delta' => 0],
                        ['value_ar' => '100 مل', 'value_en' => '100ml', 'price_delta' => 60000, 'cost_delta' => 25000],
                    ],
                ],
                [
                    'name_ar' => 'تغليف فاخر',
                    'name_en' => 'Gift Wrap',
                    'values' => [
                        ['value_ar' => 'عادي', 'value_en' => 'Standard', 'price_delta' => 0, 'cost_delta' => 0],
                        ['value_ar' => 'صندوق مخمل', 'value_en' => 'Velvet Box', 'price_delta' => 20000, 'cost_delta' => 8000],
                    ],
                ],
            ],
        ]);

        app(InventoryService::class)->for($product)->update([
            'current_stock' => 50,
            'unit_cost' => 45000,
        ]);

        return $product->fresh('inventory');
    }

    public function test_option_price_and_cost_deltas_are_computed_separately_and_hidden_from_public_api(): void
    {
        $product = $this->createFragranceWithOptions();

        // Base + 100ml (+60k price, +25k cost) + Velvet Box (+20k price, +8k cost)
        $selected = ['الحجم' => '100 مل', 'تغليف فاخر' => 'صندوق مخمل'];

        $this->assertSame(180000.0, $product->unitPriceWithOptions($selected));
        $this->assertSame(78000.0, $product->unitCostWithOptions($selected));

        // Also resolves when passed in English labels
        $selectedEn = ['Size' => '100ml', 'Gift Wrap' => 'Velvet Box'];
        $this->assertSame(180000.0, $product->unitPriceWithOptions($selectedEn));
        $this->assertSame(78000.0, $product->unitCostWithOptions($selectedEn));

        // Public API resource must expose price_delta but never leak cost_delta or cost_price
        $payload = (new ProductResource($product))->toArray(request());
        $this->assertArrayNotHasKey('cost_price', $payload);
        $this->assertSame(60000.0, $payload['options'][0]['values'][1]['price_delta']);
        $this->assertArrayNotHasKey('cost_delta', $payload['options'][0]['values'][1]);
    }

    public function test_storefront_product_page_updates_unit_price_and_subtotal_when_selecting_options(): void
    {
        $product = $this->createFragranceWithOptions();

        Livewire::test(ProductPage::class, ['slug' => $product->slug])
            ->assertSet('unitPrice', 100000.0)
            ->assertSet('subtotal', 100000.0)
            ->call('selectOption', 0, 1) // 100ml (+60,000)
            ->assertSet('unitPrice', 160000.0)
            ->assertSet('subtotal', 160000.0)
            ->call('selectOption', 1, 1) // Velvet Box (+20,000)
            ->assertSet('unitPrice', 180000.0)
            ->call('incrementQuantity')
            ->assertSet('quantity', 2)
            ->assertSet('subtotal', 360000.0);
    }

    public function test_order_placement_and_analytics_compute_accurate_profit_with_option_deltas(): void
    {
        $product = $this->createFragranceWithOptions();
        $zone = DeliveryZone::create([
            'area_name_ar' => 'حلب الجديدة',
            'area_name_en' => 'New Aleppo',
            'base_fee' => 15000,
            'is_active' => true,
        ]);

        // Place via Cart (web flow): 2 x (100ml + Velvet Box) => unit price 180k, unit cost 78k
        $cart = app(Cart::class);
        $cart->addRegular($product, 2, ['الحجم' => '100 مل', 'تغليف فاخر' => 'صندوق مخمل']);

        $order = app(OrderPlacementService::class)->place($cart->lines(), [
            'customer_name' => 'أحمد الشامي',
            'customer_phone' => '0991234567',
            'fulfillment_type' => FulfillmentType::Delivery->value,
            'delivery_zone_id' => $zone->id,
            'address_line' => 'شارع النيل',
            'payment_method' => PaymentMethod::CashOnDelivery->value,
        ]);

        $item = $order->items()->firstOrFail();

        $this->assertEquals(180000.0, (float) $item->unit_price);
        $this->assertEquals(78000.0, (float) $item->unit_cost);
        $this->assertEquals(360000.0, (float) $item->line_total);
        $this->assertEquals(360000.0, (float) $order->subtotal);
        $this->assertEquals(375000.0, (float) $order->total);

        // Order-level cost & profit (goods only: 360,000 - 156,000 = 204,000)
        $this->assertSame(156000.0, $order->costTotal());
        $this->assertSame(204000.0, $order->profitTotal());

        // Also test API LineAssembler flow: 1 x 50ml Standard => unit price 100k, unit cost 45k
        $apiLines = app(LineAssembler::class)->assembleMany([
            [
                'product_id' => $product->id,
                'quantity' => 1,
                'custom_fields' => ['Size' => '50ml', 'Gift Wrap' => 'Standard'],
            ],
        ]);
        $apiOrder = app(OrderPlacementService::class)->place($apiLines, [
            'customer_name' => 'سارة الحلبي',
            'customer_phone' => '0997654321',
            'fulfillment_type' => FulfillmentType::Pickup->value,
            'payment_method' => PaymentMethod::CashOnDelivery->value,
        ]);

        $this->assertSame(45000.0, $apiOrder->costTotal());
        $this->assertSame(55000.0, $apiOrder->profitTotal());

        // Analytics profit & best-selling profit
        $queries = app(AnalyticsQueries::class);
        $queries->flush();
        $range = DateRange::make('last_30_days');

        $margin = $queries->grossMargin($range);
        $this->assertSame(460000.0, $margin['revenue']);
        $this->assertSame(201000.0, $margin['cogs']);
        $this->assertSame(259000.0, $margin['margin']);
        $this->assertSame(56.3, $margin['margin_percent']);

        $best = $queries->bestSelling(ProductType::Regular, $range);
        $this->assertCount(1, $best);
        $this->assertEquals(259000.0, (float) $best->first()->profit);

        $overview = $queries->trafficOverview($range);
        $this->assertArrayHasKey('profit', $overview['deltas']);
    }
}
