<?php

namespace App\Services\Orders;

use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusChangedMail;
use App\Models\DeliveryZone;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\StoreLocation;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderPlacementService
{
    public function __construct(
        protected InventoryService $inventory,
        protected AnalyticsRecorder $analytics,
    ) {}

    /**
     * @param  Collection<int, CartLine>  $lines
     * @param  array{customer_name: string, customer_phone: string, customer_alt_phone?: ?string,
     *     fulfillment_type?: string, delivery_zone_id?: ?int, address_line?: ?string,
     *     latitude?: ?float, longitude?: ?float, notes?: ?string,
     *     payment_method: string, payment_reference?: ?string, channel?: string,
     *     session_id?: ?string, user_id?: ?int}  $details
     */
    public function place(Collection $lines, array $details): Order
    {
        $fulfillmentType = FulfillmentType::tryFrom($details['fulfillment_type'] ?? '') ?? FulfillmentType::Delivery;
        $isPickup = $fulfillmentType === FulfillmentType::Pickup;

        $zone = (! $isPickup && ! empty($details['delivery_zone_id'])) ? DeliveryZone::find($details['delivery_zone_id']) : null;
        $latitude = isset($details['latitude']) && is_numeric($details['latitude']) ? (float) $details['latitude'] : null;
        $longitude = isset($details['longitude']) && is_numeric($details['longitude']) ? (float) $details['longitude'] : null;
        $storeLocation = StoreLocation::nearestTo($latitude, $longitude);

        $subtotal = round($lines->sum(fn (CartLine $l) => $l->subtotal()), 2);
        $discount = round($lines->sum(fn (CartLine $l) => $l->discount()), 2);
        $deliveryFee = $isPickup ? 0.0 : (float) ($zone?->base_fee ?? 0);

        $paymentMethod = PaymentMethod::from($details['payment_method']);

        $order = DB::transaction(function () use ($lines, $details, $fulfillmentType, $zone, $storeLocation, $subtotal, $discount, $deliveryFee, $paymentMethod) {
            $order = Order::create([
                'order_number' => $this->uniqueOrderNumber(),
                'customer_name' => $details['customer_name'],
                'customer_phone' => $details['customer_phone'],
                'customer_alt_phone' => $details['customer_alt_phone'] ?? null,
                'fulfillment_type' => $fulfillmentType,
                'delivery_zone_id' => $zone?->id,
                'store_location_id' => $storeLocation?->id,
                'address_line' => $details['address_line'] ?? null,
                'latitude' => $details['latitude'] ?? null,
                'longitude' => $details['longitude'] ?? null,
                'notes' => $details['notes'] ?? null,
                // Cash is collected on arrival, so the order can be prepared straight away.
                // Sham Cash waits for staff to match the transfer, whatever the customer typed.
                'status' => $paymentMethod->isPaidUpfront() ? OrderStatus::PendingPayment : OrderStatus::Preparing,
                'payment_method' => $paymentMethod,
                'payment_status' => PaymentStatus::Pending,
                'payment_reference' => $details['payment_reference'] ?? null,
                'payment_receipt' => $details['payment_receipt'] ?? null,
                'customer_email' => $details['customer_email'] ?? null,
                'subtotal' => $subtotal,
                'discount_total' => $discount,
                'delivery_fee' => $deliveryFee,
                'total' => round($subtotal - $discount + $deliveryFee, 2),
                'locale' => app()->getLocale(),
                'channel' => $details['channel'] ?? 'web',
                'session_id' => $details['session_id'] ?? null,
                'user_id' => $details['user_id'] ?? null,
            ]);

            foreach ($lines as $line) {
                $canItem = $this->createItem($order, $line, $line->can, $line->quantity, [
                    'recommendation_set_id' => $line->set?->id,
                    'selection_source' => $line->source->value,
                    'discount_amount' => $line->discount(),
                    'custom_fields' => $line->customFields,
                ]);

                foreach ($line->items as $row) {
                    // The can quantity cascades onto every item inside it.
                    $this->createItem($order, $line, $row['product'], $row['quantity'] * $line->quantity, [
                        'linked_can_order_item_id' => $canItem->id,
                    ]);
                }
            }

            // Reserve at placement, not at payment confirmation — both payment methods leave a
            // gap between the two and we would otherwise oversell during it.
            $this->inventory->reserve($order, $this->inventory->orderQuantities($order->refresh()));

            return $order;
        });

        $this->analytics->record('order_placed', [
            'order_id' => $order->id,
            'session_id' => $details['session_id'] ?? null,
            'channel' => $details['channel'] ?? 'web',
            'properties' => [
                'total' => $order->total,
                'cans' => $lines->count(),
                'payment_method' => $order->payment_method->value,
                'delivery_zone_id' => $zone?->id,
            ],
        ]);

        if ($email = $order->customerEmail()) {
            try {
                Mail::to($email)->send(new OrderStatusChangedMail($order));
            } catch (\Throwable $e) {
                Log::warning("Failed to send order email for #{$order->order_number}: ".$e->getMessage());
            }
        }

        return $order->load('items.product', 'deliveryZone');
    }

    protected function createItem(Order $order, CartLine $line, $product, int $quantity, array $extra = []): OrderItem
    {
        $product->loadMissing('inventory');

        $customFields = (array) ($extra['custom_fields'] ?? []);
        $unitPrice = $product->unitPriceWithOptions($customFields);
        $unitCost = $product->unitCostWithOptions($customFields);

        return $order->items()->create(array_merge([
            'product_id' => $product->id,
            'product_type' => $product->type,
            // Names are snapshotted so a later catalogue rename never rewrites history.
            'product_name_ar' => $product->name_ar,
            'product_name_en' => $product->name_en,
            'quantity' => $quantity,
            'unit_price' => $unitPrice,
            'unit_cost' => $unitCost,
            'line_total' => round($unitPrice * $quantity - (float) ($extra['discount_amount'] ?? 0), 2),
        ], $extra));
    }

    protected function uniqueOrderNumber(): string
    {
        do {
            $number = Order::generateOrderNumber();
        } while (Order::where('order_number', $number)->exists());

        return $number;
    }
}
