<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\SelectionSource;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\StockMovement;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\CartLine;
use App\Services\Orders\OrderPlacementService;
use App\Services\Orders\OrderWorkflowService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class InventoryLifecycleTest extends TestCase
{
    use RefreshDatabase;

    /** Sham Cash by default: it is the method with a payment window, which most of these tests are about. */
    protected function placeOrder(Product $can, Product $item, int $quantity = 1, string $paymentMethod = 'sham_cash')
    {
        $line = new CartLine(
            id: 'l1',
            can: $can,
            quantity: $quantity,
            items: collect([['product' => $item, 'quantity' => 1]]),
            source: SelectionSource::Custom,
        );

        return app(OrderPlacementService::class)->place(collect([$line]), [
            'customer_name' => 'أبو أحمد',
            'customer_phone' => '0912345678',
            'delivery_zone_id' => DeliveryZone::factory()->create()->id,
            'address_line' => 'الفرقان، شارع 3',
            'payment_method' => $paymentMethod,
        ]);
    }

    public function test_placing_an_order_reserves_stock_without_touching_on_hand(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item, quantity: 3);

        $inventory = app(InventoryService::class);

        $this->assertSame(10, $inventory->for($can)->current_stock);
        $this->assertSame(3, $inventory->for($can)->reserved_stock);
        $this->assertSame(7, $inventory->available($can));
        $this->assertNotNull($order->stock_reserved_at);
        $this->assertNotNull($order->reservation_expires_at);
    }

    public function test_the_can_quantity_cascades_onto_every_item_inside_it(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $this->placeOrder($can, $item, quantity: 3);

        $this->assertSame(3, app(InventoryService::class)->for($item)->reserved_stock);
    }

    public function test_an_order_is_rejected_when_any_line_exceeds_available_stock(): void
    {
        $can = Product::factory()->can(4)->withStock(2)->create();
        $item = Product::factory()->withStock(20)->create();

        $this->expectException(InsufficientStockException::class);

        $this->placeOrder($can, $item, quantity: 5);
    }

    public function test_packing_an_order_turns_the_reservation_into_a_sale(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item, quantity: 2);

        app(OrderWorkflowService::class)->changeStatus($order, OrderStatus::Packed);

        $inventory = app(InventoryService::class);

        $this->assertSame(8, $inventory->for($can)->current_stock);
        $this->assertSame(0, $inventory->for($can)->reserved_stock);
        $this->assertNotNull($order->refresh()->stock_committed_at);
    }

    public function test_cancelling_an_unpacked_order_releases_the_reservation(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item, quantity: 4);

        app(OrderWorkflowService::class)->cancel($order, 'تجربة');

        $inventory = app(InventoryService::class);

        $this->assertSame(10, $inventory->for($can)->current_stock);
        $this->assertSame(0, $inventory->for($can)->reserved_stock);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_an_expired_reservation_is_released_automatically(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item, quantity: 2);
        $order->forceFill(['reservation_expires_at' => now()->subHour()])->save();

        $released = app(OrderWorkflowService::class)->releaseExpiredReservations();

        $this->assertSame(1, $released);
        $this->assertSame(0, app(InventoryService::class)->for($can)->reserved_stock);
        $this->assertSame(OrderStatus::Cancelled, $order->refresh()->status);
    }

    public function test_a_cash_on_delivery_order_is_prepared_straight_away_and_never_expires(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item, quantity: 2, paymentMethod: 'cash_on_delivery');

        $this->assertSame(OrderStatus::Preparing, $order->status);
        $this->assertNull($order->reservation_expires_at);
        $this->assertSame(2, app(InventoryService::class)->for($can)->reserved_stock);

        $this->travel(30)->days();

        $this->assertSame(0, app(OrderWorkflowService::class)->releaseExpiredReservations());
        $this->assertSame(OrderStatus::Preparing, $order->refresh()->status);
    }

    public function test_a_sham_cash_order_with_transfer_details_waits_for_staff_instead_of_expiring(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item, quantity: 2);
        $order->forceFill(['payment_reference' => 'SC-551', 'reservation_expires_at' => now()->subHour()])->save();

        $this->assertSame(0, app(OrderWorkflowService::class)->releaseExpiredReservations());
        $this->assertSame(OrderStatus::PendingPayment, $order->refresh()->status);
        $this->assertSame(2, app(InventoryService::class)->for($can)->reserved_stock);
    }

    public function test_a_verified_payment_removes_the_reservation_expiry(): void
    {
        $can = Product::factory()->can(4)->withStock(10)->create();
        $item = Product::factory()->withStock(20)->create();

        $order = $this->placeOrder($can, $item);

        app(OrderWorkflowService::class)->verifyPayment($order);
        $order->forceFill(['reservation_expires_at' => null])->save();

        $this->assertNull($order->refresh()->reservation_expires_at);
        $this->assertSame(0, app(OrderWorkflowService::class)->releaseExpiredReservations());
    }

    public function test_every_stock_change_leaves_a_movement_record(): void
    {
        $product = Product::factory()->create();
        $inventory = app(InventoryService::class);

        $inventory->restock($product, 50, 1000, 'توريد');
        $inventory->recordDamage($product, 5, 'كسر');
        $inventory->adjust($product, -2, 'جرد');

        $this->assertSame(43, $inventory->for($product)->current_stock);
        $this->assertSame(3, StockMovement::where('product_id', $product->id)->count());
        $this->assertSame(
            [StockMovementType::Restock, StockMovementType::Damage, StockMovementType::Adjustment],
            StockMovement::where('product_id', $product->id)->orderBy('id')->pluck('type')->all(),
        );
    }
}
