<?php

namespace Database\Factories;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use Illuminate\Database\Eloquent\Factories\Factory;

class OrderFactory extends Factory
{
    protected $model = Order::class;

    public function definition(): array
    {
        return [
            'order_number' => Order::generateOrderNumber(),
            'customer_name' => fake()->name(),
            'customer_email' => fake()->safeEmail(),
            'customer_phone' => '09'.fake()->numerify('########'),
            'fulfillment_type' => FulfillmentType::Delivery,
            'address_line' => fake()->address(),
            'status' => OrderStatus::PendingPayment,
            'payment_method' => PaymentMethod::CashOnDelivery,
            'payment_status' => PaymentStatus::Pending,
            'subtotal' => 50000,
            'discount_total' => 0,
            'delivery_fee' => 5000,
            'total' => 55000,
            'locale' => 'ar',
            'channel' => 'web',
            'stock_reserved_at' => now(),
            'reservation_expires_at' => now()->addHours(6),
        ];
    }
}
