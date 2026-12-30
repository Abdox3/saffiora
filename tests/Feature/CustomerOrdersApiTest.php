<?php

namespace Tests\Feature;

use App\Models\Order;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CustomerOrdersApiTest extends TestCase
{
    use RefreshDatabase;

    public function test_guest_cannot_list_orders_without_token(): void
    {
        $this->getJson('/api/v1/orders')
            ->assertUnauthorized();
    }

    public function test_authenticated_customer_sees_only_their_own_orders_newest_first(): void
    {
        $token = 'customer-secret-token';
        $customer = User::factory()->create([
            'remember_token' => hash('sha256', $token),
        ]);
        $other = User::factory()->create();

        $older = Order::factory()->create([
            'user_id' => $customer->id,
            'created_at' => now()->subDay(),
        ]);
        $newer = Order::factory()->create([
            'user_id' => $customer->id,
            'created_at' => now(),
        ]);
        $otherOrder = Order::factory()->create([
            'user_id' => $other->id,
        ]);

        $response = $this->withToken($token)
            ->getJson('/api/v1/orders')
            ->assertOk();

        $numbers = collect($response->json('data'))->pluck('order_number')->all();

        $this->assertSame([$newer->order_number, $older->order_number], $numbers);
        $this->assertNotContains($otherOrder->order_number, $numbers);
    }
}
