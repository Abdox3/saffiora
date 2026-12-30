<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AccountDeletionApiTest extends TestCase
{
    use RefreshDatabase;

    private const TOKEN = 'customer-secret-token';

    private const PASSWORD = 'test-password-1';

    public function test_customer_deletes_account_and_cart_but_orders_and_unnamed_reviews_are_kept(): void
    {
        $customer = $this->customer();
        $customer->cart()->create(['items_payload' => [['product_id' => 1, 'quantity' => 1]]]);
        $order = Order::factory()->create(['user_id' => $customer->id]);
        $review = $this->reviewFor($order, $customer);

        $other = User::factory()->create();
        $otherReview = $this->reviewFor(Order::factory()->create(['user_id' => $other->id]), $other);

        $this->withToken(self::TOKEN)
            ->deleteJson('/api/v1/auth/account', ['password' => self::PASSWORD])
            ->assertOk();

        $this->assertModelMissing($customer);
        $this->assertDatabaseMissing('user_carts', ['user_id' => $customer->id]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => null]);
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'user_id' => null, 'customer_name' => '', 'customer_email' => null]);
        $this->assertSame($review->comment, $review->fresh()->comment);
        $this->assertSame('حساب محذوف', $review->fresh()->customer_name);
        $this->assertSame($otherReview->customer_name, $otherReview->fresh()->customer_name);

        $this->getJson("/api/v1/products/{$review->product_id}/reviews", ['X-Naqsha-Locale' => 'en'])
            ->assertOk()
            ->assertJsonPath('reviews.0.customer_name', 'Deleted account')
            ->assertDontSee($customer->name);
        $this->assertModelExists($other);

        $this->withToken(self::TOKEN)->getJson('/api/v1/cart')->assertUnauthorized();
    }

    public function test_wrong_password_does_not_delete_the_account(): void
    {
        $customer = $this->customer();

        $this->withToken(self::TOKEN)
            ->deleteJson('/api/v1/auth/account', ['password' => 'not-the-password'])
            ->assertUnprocessable()
            ->assertJsonValidationErrors('password');

        $this->assertModelExists($customer);
    }

    public function test_guest_cannot_delete_an_account(): void
    {
        $this->deleteJson('/api/v1/auth/account', ['password' => self::PASSWORD])
            ->assertUnauthorized();
    }

    public function test_staff_account_cannot_be_deleted_from_the_app(): void
    {
        $staff = $this->customer();
        $staff->assignRole(Role::findOrCreate(Roles::ORDER_MANAGER));

        $this->withToken(self::TOKEN)
            ->deleteJson('/api/v1/auth/account', ['password' => self::PASSWORD])
            ->assertForbidden();

        $this->assertModelExists($staff);
    }

    private function customer(): User
    {
        return User::factory()->create([
            'password' => Hash::make(self::PASSWORD),
            'remember_token' => hash('sha256', self::TOKEN),
        ]);
    }

    private function reviewFor(Order $order, User $user): Review
    {
        return Review::create([
            'order_id' => $order->id,
            'product_id' => Product::factory()->create()->id,
            'user_id' => $user->id,
            'customer_name' => $user->name,
            'customer_email' => $user->email,
            'rating' => 5,
            'comment' => 'A lasting scent.',
        ]);
    }
}
