<?php

namespace Tests\Feature;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SelectionSource;
use App\Livewire\Storefront\CheckoutPage;
use App\Models\AnalyticsEvent;
use App\Models\AppSetting;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\Cart;
use App\Support\ShamCash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CheckoutTest extends TestCase
{
    use RefreshDatabase;

    protected function fillCart(int $quantity = 2): array
    {
        $can = Product::factory()->can(3)->withStock(20)->create();
        $items = Product::factory()->count(2)->withStock(40)->create();

        app(Cart::class)->add(
            can: $can,
            quantity: $quantity,
            items: $items->map(fn (Product $p) => ['product_id' => $p->id, 'quantity' => 1])->all(),
            source: SelectionSource::Custom,
        );

        return [$can, $items];
    }

    public function test_an_empty_cart_is_redirected_away_from_checkout(): void
    {
        Livewire::test(CheckoutPage::class)->assertRedirect(route('storefront.cart'));
    }

    public function test_a_valid_checkout_places_an_order_and_empties_the_cart(): void
    {
        [$can, $items] = $this->fillCart();
        $zone = DeliveryZone::factory()->create(['base_fee' => 15000]);

        Livewire::test(CheckoutPage::class)
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->set('payment_method', PaymentMethod::CashOnDelivery->value)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::sole();

        // Cash is collected on delivery, so the order goes straight to preparation.
        $this->assertSame(OrderStatus::Preparing, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertNull($order->reservation_expires_at);
        $this->assertEquals(15000, (float) $order->delivery_fee);
        $this->assertTrue(app(Cart::class)->isEmpty());
        // One can row plus one row per hospitality item inside it.
        $this->assertSame(3, $order->items()->count());
    }

    public function test_sham_cash_is_disabled_by_default_even_when_an_account_is_configured(): void
    {
        config(['naqsha.checkout.sham_cash_account' => '0933 111 222']);
        $this->fillCart();
        $zone = DeliveryZone::factory()->create();

        Livewire::test(CheckoutPage::class)
            ->assertViewHas('paymentMethods', [PaymentMethod::CashOnDelivery])
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->set('payment_method', PaymentMethod::ShamCash->value)
            ->set('payment_reference', 'SC-1')
            ->call('placeOrder')
            ->assertHasErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_sham_cash_is_not_offered_until_an_account_is_set(): void
    {
        AppSetting::set(ShamCash::ENABLED_KEY, true);
        config(['naqsha.checkout.sham_cash_account' => null]);
        $this->fillCart();
        $zone = DeliveryZone::factory()->create();

        Livewire::test(CheckoutPage::class)
            ->assertViewHas('paymentMethods', [PaymentMethod::CashOnDelivery])
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->set('payment_method', PaymentMethod::ShamCash->value)
            ->set('payment_reference', 'SC-1')
            ->call('placeOrder')
            ->assertHasErrors('payment_method');

        $this->assertSame(0, Order::count());
    }

    public function test_sham_cash_checkout_shows_the_account_to_pay(): void
    {
        AppSetting::set(ShamCash::ENABLED_KEY, true);
        config(['naqsha.checkout.sham_cash_account' => '0933 111 222']);
        $this->fillCart();

        Livewire::test(CheckoutPage::class)
            ->set('payment_method', PaymentMethod::ShamCash->value)
            ->assertSee('0933 111 222');
    }

    public function test_sham_cash_requires_a_transfer_reference(): void
    {
        AppSetting::set(ShamCash::ENABLED_KEY, true);
        config(['naqsha.checkout.sham_cash_account' => '0933 111 222']);
        $this->fillCart();
        $zone = DeliveryZone::factory()->create();

        Livewire::test(CheckoutPage::class)
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->set('payment_method', PaymentMethod::ShamCash->value)
            ->call('placeOrder')
            ->assertHasErrors('payment_reference');

        $this->assertSame(0, Order::count());
    }

    public function test_an_invalid_phone_number_is_rejected(): void
    {
        $this->fillCart();
        $zone = DeliveryZone::factory()->create();

        Livewire::test(CheckoutPage::class)
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '12345')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->call('placeOrder')
            ->assertHasErrors('customer_phone');
    }

    public function test_the_checkout_funnel_is_logged(): void
    {
        $this->fillCart();
        $zone = DeliveryZone::factory()->create();

        Livewire::test(CheckoutPage::class)
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->call('placeOrder');

        $this->assertTrue(AnalyticsEvent::where('name', 'checkout_started')->exists());
        $this->assertTrue(AnalyticsEvent::where('name', 'order_placed')->exists());
    }

    public function test_repeated_checkouts_are_throttled(): void
    {
        config(['naqsha.checkout.rate_limit_per_hour' => 1]);

        $zone = DeliveryZone::factory()->create();

        $submit = function () use ($zone) {
            return Livewire::test(CheckoutPage::class)
                ->set('customer_name', 'سامر الحلبي')
                ->set('customer_phone', '0912345678')
                ->set('delivery_zone_id', $zone->id)
                ->set('address_line', 'حلب، الفرقان، شارع 3')
                ->call('placeOrder');
        };

        $this->fillCart();
        $submit();

        $this->fillCart();
        $submit()->assertSet('error', __('naqsha.checkout.too_many_attempts'));

        $this->assertSame(1, Order::count());
    }

    public function test_pickup_fulfillment_has_zero_delivery_fee_and_requires_no_zone(): void
    {
        $this->fillCart();

        Livewire::test(CheckoutPage::class)
            ->set('fulfillment_type', FulfillmentType::Pickup->value)
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('payment_method', PaymentMethod::CashOnDelivery->value)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::sole();

        $this->assertSame(FulfillmentType::Pickup, $order->fulfillment_type);
        $this->assertEquals(0, (float) $order->delivery_fee);
        $this->assertNull($order->delivery_zone_id);
    }

    public function test_delivery_fulfillment_records_latitude_and_longitude(): void
    {
        $this->fillCart();
        $zone = DeliveryZone::factory()->create(['base_fee' => 12000]);

        Livewire::test(CheckoutPage::class)
            ->set('fulfillment_type', FulfillmentType::Delivery->value)
            ->set('customer_name', 'سامر الحلبي')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'دمشق، المزة، أوتستراد')
            ->set('latitude', 33.5138)
            ->set('longitude', 36.2765)
            ->set('payment_method', PaymentMethod::CashOnDelivery->value)
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::sole();

        $this->assertSame(FulfillmentType::Delivery, $order->fulfillment_type);
        $this->assertEquals(33.5138, (float) $order->latitude);
        $this->assertEquals(36.2765, (float) $order->longitude);
        $this->assertEquals(12000, (float) $order->delivery_fee);
    }

    public function test_cart_syncs_with_authenticated_user(): void
    {
        $user = User::factory()->create();
        $this->actingAs($user);

        $this->fillCart(3);

        $this->assertDatabaseHas('user_carts', [
            'user_id' => $user->id,
        ]);

        $userCart = $user->cart;
        $this->assertNotNull($userCart);
        $this->assertNotEmpty($userCart->items_payload);
    }
}
