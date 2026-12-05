<?php

namespace Tests\Feature;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Enums\SelectionSource;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\OrderConfirmation;
use App\Mail\OrderStatusChangedMail;
use App\Mail\ProductReviewInvitationMail;
use App\Models\AppSetting;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Services\Orders\Cart;
use App\Services\Orders\OrderWorkflowService;
use App\Support\OrderAccess;
use App\Support\Roles;
use App\Support\ShamCash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\Mail;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class OrderStatusAndReviewWorkflowTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Role::firstOrCreate(['name' => Roles::ADMIN, 'guard_name' => 'web']);
        Role::firstOrCreate(['name' => Roles::ORDER_MANAGER, 'guard_name' => 'web']);
    }

    protected function fillCart(int $quantity = 1): array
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

    public function test_a_sham_cash_reference_waits_for_staff_to_verify_it(): void
    {
        Mail::fake();
        AppSetting::set(ShamCash::ENABLED_KEY, true);
        config(['naqsha.checkout.sham_cash_account' => '0933 111 222']);
        $this->fillCart();
        $zone = DeliveryZone::factory()->create(['base_fee' => 10000]);

        Livewire::test(CheckoutPage::class)
            ->set('customer_name', 'أحمد السوري')
            ->set('customer_email', 'ahmad@example.com')
            ->set('customer_phone', '0912345678')
            ->set('delivery_zone_id', $zone->id)
            ->set('address_line', 'حلب، الفرقان، شارع 3')
            ->set('payment_method', PaymentMethod::ShamCash->value)
            ->set('payment_reference', 'SHAM-123456')
            ->call('placeOrder')
            ->assertHasNoErrors();

        $order = Order::sole();

        // A typed reference proves nothing until staff match it against the merchant dashboard.
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertTrue($order->isAwaitingPaymentReview());
        $this->assertSame('SHAM-123456', $order->payment_reference);
        $this->assertSame('ahmad@example.com', $order->customer_email);

        Mail::assertSent(OrderStatusChangedMail::class, function ($mail) use ($order) {
            return $mail->hasTo('ahmad@example.com') && $mail->order->id === $order->id;
        });
    }

    public function test_the_customer_can_send_sham_cash_details_from_the_order_page(): void
    {
        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_reference' => null,
        ]);
        OrderAccess::grant($order);

        Livewire::test(OrderConfirmation::class, ['orderNumber' => $order->order_number])
            ->set('payment_reference', 'SHAM-789012')
            ->call('submitPayment')
            ->assertHasNoErrors();

        $order->refresh();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(PaymentStatus::Pending, $order->payment_status);
        $this->assertSame('SHAM-789012', $order->payment_reference);
    }

    public function test_spoofed_php_receipt_upload_is_rejected(): void
    {
        $order = Order::factory()->create([
            'customer_phone' => '0912345678',
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_reference' => null,
        ]);

        // Polyglot payload: PNG magic header followed by PHP code with a .php filename.
        $polyglot = UploadedFile::fake()->createWithContent(
            'shell.php',
            "\x89PNG\r\n\x1a\n<?php echo 'pwned'; ?>"
        );

        $this->postJson("/api/v1/orders/{$order->order_number}/pay", [
            'phone' => '0912345678',
            'payment_reference' => 'SHAM-999',
            'receipt' => $polyglot,
        ])->assertStatus(422)->assertJsonValidationErrors('receipt');
    }

    public function test_payment_details_cannot_reopen_an_order_that_is_not_waiting_for_a_transfer(): void
    {
        $cancelled = Order::factory()->create([
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::Cancelled,
            'payment_status' => PaymentStatus::Failed,
        ]);
        $cash = Order::factory()->create(['status' => OrderStatus::Preparing]);

        foreach ([$cancelled, $cash] as $order) {
            OrderAccess::grant($order);
            $status = $order->status;

            Livewire::test(OrderConfirmation::class, ['orderNumber' => $order->order_number])
                ->set('payment_reference', 'FAKE-1')
                ->call('submitPayment')
                ->assertSet('paymentError', __('naqsha.checkout.payment_submit_closed'));

            $this->assertSame($status, $order->refresh()->status);
            $this->assertNull($order->payment_reference);
        }
    }

    public function test_an_order_page_is_locked_to_anyone_without_the_phone_number(): void
    {
        $order = Order::factory()->create([
            'customer_phone' => '0912345678',
            'address_line' => 'حلب، شارع النيل، بناء 7',
        ]);

        Livewire::test(OrderConfirmation::class, ['orderNumber' => $order->order_number])
            ->assertSee(__('naqsha.order_access.title'))
            ->assertDontSee('شارع النيل')
            ->set('lookup_phone', '0999999999')
            ->call('unlock')
            ->assertSet('lookupError', __('naqsha.order_access.wrong_phone'))
            ->assertDontSee('شارع النيل')
            ->set('lookup_phone', '+963 912 345 678')
            ->call('unlock')
            ->assertSee('شارع النيل');
    }

    public function test_the_signed_link_in_our_emails_opens_the_order(): void
    {
        $order = Order::factory()->create(['address_line' => 'حلب، شارع النيل، بناء 7']);

        $this->get(route('storefront.confirmation', $order->order_number).'?signature=forged')
            ->assertOk()
            ->assertDontSee('شارع النيل');

        $this->get(OrderAccess::signedUrl($order))->assertOk()->assertSee('شارع النيل');
    }

    public function test_a_cash_on_delivery_order_ships_unpaid_and_completing_it_records_the_cash(): void
    {
        Mail::fake();
        $manager = User::factory()->create();
        $manager->assignRole(Roles::ORDER_MANAGER);
        $this->actingAs($manager);

        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::CashOnDelivery,
            'fulfillment_type' => FulfillmentType::Delivery,
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Pending,
        ]);

        $this->assertTrue($order->isClearedToShip());

        app(OrderWorkflowService::class)->markDelivering($order);
        $this->assertSame(PaymentStatus::Pending, $order->refresh()->payment_status);

        app(OrderWorkflowService::class)->markCompleted($order, $manager);

        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);
        $this->assertSame(PaymentStatus::Verified, $order->payment_status);
        $this->assertSame($manager->id, $order->payment_verified_by);
        $this->assertNotNull($order->payment_verified_at);
    }

    public function test_an_unverified_sham_cash_order_cannot_ship(): void
    {
        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_reference' => 'SC-1',
        ]);

        $this->assertFalse($order->isClearedToShip());
    }

    public function test_admin_can_approve_payment_and_send_email_in_user_locale(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $admin->assignRole(Roles::ADMIN);

        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'locale' => 'en',
            'customer_email' => 'john@example.com',
        ]);

        app(OrderWorkflowService::class)->approvePayment($order, $admin, 'REF-999');

        $order->refresh();
        $this->assertSame(PaymentStatus::Verified, $order->payment_status);
        $this->assertSame(OrderStatus::Preparing, $order->status);
        $this->assertSame('REF-999', $order->payment_reference);
        $this->assertNull($order->reservation_expires_at);

        Mail::assertSent(OrderStatusChangedMail::class, function ($mail) {
            return $mail->hasTo('john@example.com') && $mail->locale === 'en';
        });
    }

    public function test_admin_can_reject_payment_with_reason_releasing_stock_and_sending_email(): void
    {
        Mail::fake();
        $admin = User::factory()->create();
        $admin->assignRole(Roles::ADMIN);

        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'customer_email' => 'reject@example.com',
            'locale' => 'ar',
        ]);

        app(OrderWorkflowService::class)->rejectPayment($order, 'رقم الإشعار غير مطابق للمبلغ المطلوب', $admin);

        $order->refresh();
        $this->assertSame(PaymentStatus::Failed, $order->payment_status);
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('رقم الإشعار غير مطابق للمبلغ المطلوب', $order->rejection_reason);
        $this->assertNotNull($order->cancelled_at);

        Mail::assertSent(OrderStatusChangedMail::class, function ($mail) {
            return $mail->hasTo('reject@example.com')
                && $mail->reason === 'رقم الإشعار غير مطابق للمبلغ المطلوب';
        });
    }

    public function test_approved_delivery_order_can_advance_to_delivering_then_completed(): void
    {
        Mail::fake();
        $order = Order::factory()->create([
            'fulfillment_type' => FulfillmentType::Delivery,
            'status' => OrderStatus::Preparing,
            'payment_status' => PaymentStatus::Verified,
            'customer_email' => 'delivery@example.com',
            'locale' => 'ar',
        ]);

        // Advance to Delivering
        app(OrderWorkflowService::class)->markDelivering($order);
        $order->refresh();
        $this->assertSame(OrderStatus::Delivering, $order->status);

        // Advance to Completed
        app(OrderWorkflowService::class)->markCompleted($order);
        $order->refresh();
        $this->assertSame(OrderStatus::Completed, $order->status);

        Mail::assertSent(OrderStatusChangedMail::class, function ($mail) {
            return $mail->order->status === OrderStatus::Completed;
        });
    }

    public function test_completed_order_sends_review_invitation_email_and_customer_can_review(): void
    {
        Mail::fake();
        $product = Product::factory()->regular()->create(['name_ar' => 'فنجان قهوة فاخر']);

        $order = Order::factory()->create([
            'status' => OrderStatus::Delivering,
            'payment_status' => PaymentStatus::Verified,
            'customer_name' => 'خالد',
            'customer_email' => 'khaled@example.com',
            'locale' => 'ar',
        ]);

        $order->items()->create([
            'product_id' => $product->id,
            'product_type' => $product->type,
            'product_name_ar' => $product->name_ar,
            'quantity' => 1,
            'unit_price' => 50000,
            'line_total' => 50000,
        ]);

        // Mark completed
        app(OrderWorkflowService::class)->markCompleted($order);

        // Assert review invitation email was sent
        Mail::assertSent(ProductReviewInvitationMail::class, function ($mail) use ($product) {
            return $mail->hasTo('khaled@example.com')
                && $mail->products->contains('id', $product->id);
        });

        // Customer opens their order (from the email link) and submits a review (1 to 5 stars)
        OrderAccess::grant($order);
        Livewire::test(OrderConfirmation::class, ['orderNumber' => $order->order_number])
            ->set('ratings.'.$product->id, 5)
            ->set('comments.'.$product->id, 'جودة ممتازة وتغليف رائع جداً!')
            ->call('submitReview', $product->id)
            ->assertHasNoErrors();

        $review = Review::sole();
        $this->assertSame($order->id, $review->order_id);
        $this->assertSame($product->id, $review->product_id);
        $this->assertSame(5, $review->rating);
        $this->assertSame('جودة ممتازة وتغليف رائع جداً!', $review->comment);
        $this->assertTrue($review->is_approved);

        // Verify product average rating
        $this->assertEquals(5.0, $product->averageRating());
        $this->assertSame(1, $product->reviewsCount());

        // Attempting to review again is prevented
        Livewire::test(OrderConfirmation::class, ['orderNumber' => $order->order_number])
            ->set('ratings.'.$product->id, 3)
            ->call('submitReview', $product->id)
            ->assertHasNoErrors();

        $this->assertSame(1, Review::count());
    }

    public function test_api_submit_payment_and_review(): void
    {
        $product = Product::factory()->regular()->create();
        $order = Order::factory()->create([
            'payment_method' => PaymentMethod::ShamCash,
            'status' => OrderStatus::PendingPayment,
            'payment_status' => PaymentStatus::Pending,
            'payment_reference' => null,
            'customer_phone' => '0912345678',
        ]);
        $order->items()->create([
            'product_id' => $product->id,
            'product_type' => $product->type,
            'product_name_ar' => $product->name_ar,
            'quantity' => 1,
            'unit_price' => 25000,
            'line_total' => 25000,
        ]);

        // 1. Pay via API — only with the phone number the order was placed with
        $this->postJson("/api/v1/orders/{$order->order_number}/pay", [
            'phone' => '0999999999',
            'payment_reference' => 'API-PAY-111',
        ])->assertNotFound();

        $payRes = $this->postJson("/api/v1/orders/{$order->order_number}/pay", [
            'phone' => '0912345678',
            'payment_reference' => 'API-PAY-111',
        ]);
        $payRes->assertOk();
        $order->refresh();
        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame('API-PAY-111', $order->payment_reference);

        // 2. Mark completed
        app(OrderWorkflowService::class)->approvePayment($order);
        app(OrderWorkflowService::class)->markCompleted($order);

        // 3. Submit review via API
        $revRes = $this->postJson("/api/v1/orders/{$order->order_number}/reviews", [
            'phone' => '0912345678',
            'product_id' => $product->id,
            'rating' => 4,
            'comment' => 'Great product from API',
        ]);
        $revRes->assertStatus(201);

        $this->assertDatabaseHas('reviews', [
            'order_id' => $order->id,
            'product_id' => $product->id,
            'rating' => 4,
        ]);
    }
}
