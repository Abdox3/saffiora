<?php

namespace App\Http\Resources;

use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class OrderResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'order_number' => $this->order_number,
            'fulfillment_type' => $this->fulfillment_type?->value ?? 'delivery',
            'fulfillment_type_label' => $this->fulfillment_type?->label() ?? __('naqsha.fulfillment.delivery'),
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'payment_status' => $this->payment_status->value,
            'payment_status_label' => $this->payment_status->label(),
            'payment_reference' => $this->payment_reference,
            'payment_receipt' => $this->payment_receipt ? asset('storage/'.$this->payment_receipt) : null,
            'rejection_reason' => $this->rejection_reason ?: $this->cancellation_reason,
            'customer_name' => $this->customer_name,
            'customer_email' => $this->customerEmail(),
            'customer_phone' => $this->customer_phone,
            'address_line' => $this->address_line,
            'latitude' => $this->latitude ? (float) $this->latitude : null,
            'longitude' => $this->longitude ? (float) $this->longitude : null,
            'delivery_zone' => $this->whenLoaded('deliveryZone', fn () => $this->deliveryZone
                ? new DeliveryZoneResource($this->deliveryZone)
                : null),
            'subtotal' => (float) $this->subtotal,
            'discount_total' => (float) $this->discount_total,
            'delivery_fee' => (float) $this->delivery_fee,
            'total' => (float) $this->total,
            'reservation_expires_at' => $this->reservation_expires_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
            'cans' => $this->canItems->map(fn ($canItem) => [
                'product_id' => $canItem->product_id,
                'name' => $canItem->product_name,
                'quantity' => $canItem->quantity,
                'unit_price' => (float) $canItem->unit_price,
                'line_total' => (float) $canItem->line_total,
                'selection_source' => $canItem->selection_source?->value,
                'selection_source_label' => $canItem->selection_source?->label(),
                'recommendation_set_id' => $canItem->recommendation_set_id,
                'items' => $canItem->hospitalityItems->map(fn ($item) => [
                    'product_id' => $item->product_id,
                    'name' => $item->product_name,
                    'quantity' => $item->quantity,
                    'unit_price' => (float) $item->unit_price,
                    'line_total' => (float) $item->line_total,
                ])->values(),
            ])->values(),
        ];
    }
}
