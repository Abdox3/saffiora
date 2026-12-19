<?php

namespace Tests\Feature;

use App\Enums\DeliveryOutcome;
use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\ProductType;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\StoreLocation;
use App\Models\User;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\Cart;
use App\Services\Orders\OrderPlacementService;
use App\Services\Orders\OrderWorkflowService;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class DeliveryDriverFlowTest extends TestCase
{
    use RefreshDatabase;

    protected User $admin;

    protected User $driver1;

    protected User $driver2;

    protected DeliveryZone $zone;

    protected Product $product;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Roles::ALL as $role) {
            Role::firstOrCreate(['name' => $role]);
        }

        $this->admin = User::factory()->create(['is_active' => true]);
        $this->admin->assignRole(Roles::ADMIN);

        $this->driver1 = User::factory()->create([
            'name' => 'خالد المندوب',
            'email' => 'driver1@saffiora.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);
        $this->driver1->assignRole(Roles::DELIVERY_DRIVER);

        $this->driver2 = User::factory()->create([
            'name' => 'أحمد المندوب',
            'email' => 'driver2@saffiora.test',
            'password' => 'secret123',
            'is_active' => true,
        ]);
        $this->driver2->assignRole(Roles::DELIVERY_DRIVER);

        $this->zone = DeliveryZone::create([
            'area_name_ar' => 'الفرقان',
            'area_name_en' => 'Al-Furqan',
            'base_fee' => 20000,
            'is_active' => true,
        ]);

        $this->product = Product::create([
            'type' => ProductType::Regular,
            'name_ar' => 'عود الشام',
            'name_en' => 'Sham Oud',
            'slug' => 'sham-oud',
            'price' => 300000,
            'cost_price' => 150000,
            'is_active' => true,
            'is_unlimited_stock' => true,
        ]);
        app(InventoryService::class)->for($this->product)->update(['current_stock' => 20, 'unit_cost' => 150000]);
    }

    protected function placeDeliveryOrder(float $lat = 36.2150, float $lng = 37.1200, string $phone = '0991112233'): Order
    {
        $cart = app(Cart::class);
        $cart->clear();
        $cart->addRegular($this->product, 1);

        return app(OrderPlacementService::class)->place($cart->lines(), [
            'customer_name' => 'عميل تجريبي',
            'customer_phone' => $phone,
            'fulfillment_type' => FulfillmentType::Delivery->value,
            'delivery_zone_id' => $this->zone->id,
            'address_line' => 'شارع الفرقان الرئيسي',
            'latitude' => $lat,
            'longitude' => $lng,
            'payment_method' => PaymentMethod::CashOnDelivery->value,
        ]);
    }

    public function test_nearest_store_location_is_automatically_selected_without_user_choice(): void
    {
        $aleppo = StoreLocation::firstOrFail();

        $damascus = StoreLocation::create([
            'name_ar' => 'متجر سافيورا — دمشق',
            'name_en' => 'Saffiora Store — Damascus',
            'city_ar' => 'دمشق',
            'city_en' => 'Damascus',
            'address_ar' => 'دمشق، المزة',
            'latitude' => 33.5138,
            'longitude' => 36.2765,
            'is_default' => false,
            'is_active' => true,
        ]);

        $aleppoOrder = $this->placeDeliveryOrder(36.2100, 37.1400);
        $damascusOrder = $this->placeDeliveryOrder(33.5050, 36.2600);

        $this->assertSame($aleppo->id, $aleppoOrder->store_location_id);
        $this->assertSame($damascus->id, $damascusOrder->store_location_id);
        $this->assertNotNull($aleppoOrder->expectedDeliveryDistanceKm());
        $this->assertGreaterThan(0, $aleppoOrder->expectedDeliveryDistanceKm());
    }

    public function test_full_delivery_driver_lifecycle_hides_phone_until_approval_blocks_double_claim_and_handles_outcomes(): void
    {
        // Delivery driver cannot access Filament admin panel
        $this->actingAs($this->driver1)->get('/admin')->assertForbidden();

        // Login via delivery API
        $token1 = $this->postJson('/api/v1/delivery/login', [
            'email' => 'driver1@saffiora.test',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $token2 = $this->postJson('/api/v1/delivery/login', [
            'email' => 'driver2@saffiora.test',
            'password' => 'secret123',
        ])->assertOk()->json('token');

        $orderA = $this->placeDeliveryOrder(36.2200, 37.1500, '0991112233');
        $orderB = $this->placeDeliveryOrder(36.1900, 37.1100, '0994445566');
        $orderC = $this->placeDeliveryOrder(36.2300, 37.1600, '0997778899');

        // 1. Available orders show pickup, delivery, fee, distance — but HIDE phone
        $availRes = $this->withToken($token1)->getJson('/api/v1/delivery/orders/available')->assertOk();
        $availRes->assertJsonCount(3, 'data');
        $first = $availRes->json('data.0');
        $this->assertFalse($first['phone_visible']);
        $this->assertNull($first['customer_phone']);
        $this->assertNotNull($first['pickup_location']['name_ar']);
        $this->assertNotNull($first['expected_distance_km']);
        $this->assertEquals(20000.0, $first['delivery_fee']);

        // 2. Driver 1 claims Order A -> succeeds, phone STILL hidden until admin approves
        $claimRes = $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderA->id}/claim")->assertOk();
        $this->assertSame('pending_approval', $claimRes->json('data.claim_status'));
        $this->assertFalse($claimRes->json('data.phone_visible'));
        $this->assertNull($claimRes->json('data.customer_phone'));

        // 3. Driver 2 CANNOT claim Order A (409 Conflict)
        $this->withToken($token2)->postJson("/api/v1/delivery/orders/{$orderA->id}/claim")->assertStatus(409);

        // 4. Driver 1 CAN claim multiple orders (Order B and Order C too)
        $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderB->id}/claim")->assertOk();
        $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderC->id}/claim")->assertOk();

        $this->withToken($token1)->getJson('/api/v1/delivery/orders/mine')->assertOk()->assertJsonCount(3, 'data');

        // 5. Admin approves handover for Order A, B, C -> status becomes Delivering & phone becomes visible!
        $workflow = app(OrderWorkflowService::class);
        $workflow->approveDeliveryHandover($orderA, $this->admin);
        $workflow->approveDeliveryHandover($orderB, $this->admin);
        $workflow->approveDeliveryHandover($orderC, $this->admin);

        $orderA->refresh();
        $this->assertSame(OrderStatus::Delivering, $orderA->status);
        $this->assertNotNull($orderA->delivery_approved_at);

        $approvedShow = $this->withToken($token1)->getJson("/api/v1/delivery/orders/{$orderA->id}")->assertOk();
        $this->assertTrue($approvedShow->json('data.phone_visible'));
        $this->assertSame('0991112233', $approvedShow->json('data.customer_phone'));

        // Notifications feed reports handover_approved events
        $notifRes = $this->withToken($token1)
            ->getJson('/api/v1/delivery/notifications?since='.urlencode(now()->subMinute()->toIso8601String()))
            ->assertOk();
        $this->assertNotEmpty($notifRes->json('events'));

        // 6a. Outcome 1: Delivered & Cash Collected (COD) -> completes order & verifies payment
        $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderA->id}/outcome", [
            'outcome' => DeliveryOutcome::Delivered->value,
        ])->assertOk();

        $orderA->refresh();
        $this->assertSame(OrderStatus::Completed, $orderA->status);
        $this->assertSame(PaymentStatus::Verified, $orderA->payment_status);
        $this->assertSame(DeliveryOutcome::Delivered, $orderA->delivery_outcome);

        // 6b. Outcome 2: Customer did not receive -> recorded & flagged for admin review
        $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderB->id}/outcome", [
            'outcome' => DeliveryOutcome::CustomerDidNotReceive->value,
        ])->assertOk();

        $orderB->refresh();
        $this->assertSame(OrderStatus::Delivering, $orderB->status);
        $this->assertSame(DeliveryOutcome::CustomerDidNotReceive, $orderB->delivery_outcome);
        $this->assertTrue($orderB->hasDeliveryIssue());

        // 6c. Outcome 3: Other -> requires note!
        $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderC->id}/outcome", [
            'outcome' => DeliveryOutcome::Other->value,
        ])->assertStatus(422);

        $this->withToken($token1)->postJson("/api/v1/delivery/orders/{$orderC->id}/outcome", [
            'outcome' => DeliveryOutcome::Other->value,
            'note' => 'العنوان غير واضح والهاتف مغلق',
        ])->assertOk();

        $orderC->refresh();
        $this->assertSame(DeliveryOutcome::Other, $orderC->delivery_outcome);
        $this->assertSame('العنوان غير واضح والهاتف مغلق', $orderC->delivery_issue_note);
        $this->assertTrue($orderC->hasDeliveryIssue());
    }
}
