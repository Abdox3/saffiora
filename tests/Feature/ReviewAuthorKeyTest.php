<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReviewAuthorKeyTest extends TestCase
{
    use RefreshDatabase;

    public function test_reviews_by_one_customer_share_a_key_that_does_not_identify_them(): void
    {
        $customer = User::factory()->create();
        $other = User::factory()->create();
        $first = Product::factory()->create();
        $second = Product::factory()->create();

        $this->review($first, $customer, $customer->email);
        $this->review($second, $customer, $customer->email);
        $this->review($second, $other, $other->email);

        $key = $this->keys($first)[0];
        $keys = $this->keys($second);

        $this->assertMatchesRegularExpression('/^[0-9a-f]{32}$/', $key);
        $this->assertCount(2, array_unique($keys));
        $this->assertContains($key, $keys);

        $this->getJson("/api/v1/products/{$first->id}/reviews")
            ->assertDontSee($customer->email)
            ->assertJsonMissingPath('reviews.0.user_id');
    }

    public function test_guest_reviews_are_grouped_by_email_and_otherwise_by_order(): void
    {
        $product = Product::factory()->create();

        $this->review($product, null, 'guest@example.com');
        $this->review($product, null, 'Guest@Example.com');
        $this->review($product, null, null);
        $this->review($product, null, null);

        $this->assertCount(3, array_unique($this->keys($product)));
    }

    /** @return list<string> */
    private function keys(Product $product): array
    {
        return $this->getJson("/api/v1/products/{$product->id}/reviews")
            ->assertOk()
            ->json('reviews.*.author_key');
    }

    private function review(Product $product, ?User $user, ?string $email): void
    {
        Review::create([
            'order_id' => Order::factory()->create(['user_id' => $user?->id])->id,
            'product_id' => $product->id,
            'user_id' => $user?->id,
            'customer_name' => 'Test Customer',
            'customer_email' => $email,
            'rating' => 4,
        ]);
    }
}
