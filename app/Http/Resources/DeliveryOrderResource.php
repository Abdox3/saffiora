<?php

namespace App\Http\Resources;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\StoreLocation;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Order */
class DeliveryOrderResource extends JsonResource
{
    public function __construct($resource, protected ?User $viewer = null)
    {
        parent::__construct($resource);
    }

    public function toArray(Request $request): array
    {
        $viewer = $this->viewer;
        $phoneVisible = $viewer !== null && $this->isDeliveryApprovedForDriver($viewer);

        $pickup = $this->relationLoaded('storeLocation')
            ? $this->storeLocation
            : $this->storeLocation()->first();
        $pickup ??= StoreLocation::nearestTo($this->latitude, $this->longitude);

        $claimStatus = match (true) {
            $this->hasDeliveryIssue() => 'issue_reported',
            $this->isCompleted() => 'completed',
            $this->delivery_approved_at !== null => 'approved',
            $this->delivery_driver_id !== null => 'pending_approval',
            default => 'available',
        };

        $cashToCollect = ($this->isCashOnDelivery() && ! $this->isPaid())
            ? (float) $this->total
            : 0.0;

        return [
            'id' => $this->id,
            'order_number' => $this->order_number,
            'status' => $this->status->value,
            'status_label' => $this->status->label(),
            'claim_status' => $claimStatus,
            'is_approved' => $this->delivery_approved_at !== null,
            'can_report_outcome' => $phoneVisible && $this->status === OrderStatus::Delivering && ! $this->hasDeliveryIssue(),
            'customer_name' => $this->customer_name,
            // Client phone is strictly hidden until admin approves handing the order to this driver.
            'phone_visible' => $phoneVisible,
            'customer_phone' => $phoneVisible ? $this->customer_phone : null,
            'customer_alt_phone' => $phoneVisible ? $this->customer_alt_phone : null,
            'pickup_location' => $pickup ? [
                'id' => $pickup->id,
                'name' => $pickup->name,
                'name_ar' => $pickup->name_ar,
                'name_en' => $pickup->name_en,
                'city' => $pickup->city,
                'address' => $pickup->address,
                'address_ar' => $pickup->address_ar,
                'address_en' => $pickup->address_en,
                'phone' => $pickup->phone,
                'latitude' => (float) $pickup->latitude,
                'longitude' => (float) $pickup->longitude,
            ] : null,
            'delivery_address' => [
                'zone_id' => $this->delivery_zone_id,
                'zone_name' => $this->deliveryZone?->area_name,
                'zone_name_ar' => $this->deliveryZone?->area_name_ar,
                'zone_name_en' => $this->deliveryZone?->area_name_en,
                'address_line' => $this->address_line,
                'latitude' => $this->latitude !== null ? (float) $this->latitude : null,
                'longitude' => $this->longitude !== null ? (float) $this->longitude : null,
            ],
            'delivery_fee' => (float) $this->delivery_fee,
            'order_total' => (float) $this->total,
            'cash_to_collect' => $cashToCollect,
            'payment_method' => $this->payment_method->value,
            'payment_method_label' => $this->payment_method->label(),
            'is_cash_on_delivery' => $this->isCashOnDelivery(),
            'is_paid' => $this->isPaid(),
            'expected_distance_km' => $pickup?->expectedDistanceKmTo($this->latitude, $this->longitude),
            'items_count' => $this->relationLoaded('items')
                ? (int) $this->items->sum('quantity')
                : (int) $this->items()->sum('quantity'),
            'notes' => $this->notes,
            'delivery_claimed_at' => $this->delivery_claimed_at?->toIso8601String(),
            'delivery_approved_at' => $this->delivery_approved_at?->toIso8601String(),
            'delivery_outcome' => $this->delivery_outcome?->value,
            'delivery_outcome_label' => $this->delivery_outcome?->label(),
            'delivery_issue_note' => $this->delivery_issue_note,
            'delivery_issue_reported_at' => $this->delivery_issue_reported_at?->toIso8601String(),
            'created_at' => $this->created_at?->toIso8601String(),
        ];
    }
}
