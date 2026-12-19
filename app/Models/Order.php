<?php

namespace App\Models;

use App\Enums\DeliveryOutcome;
use App\Enums\FulfillmentType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;

class Order extends Model
{
    use HasFactory;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'fulfillment_type' => FulfillmentType::class,
            'status' => OrderStatus::class,
            'payment_method' => PaymentMethod::class,
            'payment_status' => PaymentStatus::class,
            'payment_verified_at' => 'datetime',
            'stock_reserved_at' => 'datetime',
            'reservation_expires_at' => 'datetime',
            'stock_committed_at' => 'datetime',
            'cancelled_at' => 'datetime',
            'delivery_claimed_at' => 'datetime',
            'delivery_approved_at' => 'datetime',
            'delivery_outcome' => DeliveryOutcome::class,
            'delivery_issue_reported_at' => 'datetime',
            'subtotal' => 'decimal:2',
            'discount_total' => 'decimal:2',
            'delivery_fee' => 'decimal:2',
            'total' => 'decimal:2',
            'latitude' => 'float',
            'longitude' => 'float',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function isPickup(): bool
    {
        return $this->fulfillment_type === FulfillmentType::Pickup;
    }

    public function isDelivery(): bool
    {
        return $this->fulfillment_type === FulfillmentType::Delivery;
    }

    public function items(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    /** Total cost of goods across all order items (snapshotted at placement). */
    public function costTotal(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        return round((float) $items->sum(fn (OrderItem $item) => (float) $item->unit_cost * $item->quantity), 2);
    }

    /** Product profit on this order: goods revenue (line_total) minus goods cost (COGS). */
    public function profitTotal(): float
    {
        $items = $this->relationLoaded('items') ? $this->items : $this->items()->get();

        $goodsRevenue = (float) $items->sum(fn (OrderItem $item) => (float) $item->line_total);
        $goodsCost = (float) $items->sum(fn (OrderItem $item) => (float) $item->unit_cost * $item->quantity);

        return round($goodsRevenue - $goodsCost, 2);
    }

    /** Can rows only; each carries its own hospitality items via linked_can_order_item_id. */
    public function canItems(): HasMany
    {
        return $this->hasMany(OrderItem::class)->whereNull('linked_can_order_item_id');
    }

    public function deliveryZone(): BelongsTo
    {
        return $this->belongsTo(DeliveryZone::class);
    }

    public function storeLocation(): BelongsTo
    {
        return $this->belongsTo(StoreLocation::class);
    }

    public function deliveryDriver(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_driver_id');
    }

    public function deliveryApprover(): BelongsTo
    {
        return $this->belongsTo(User::class, 'delivery_approved_by');
    }

    public function isAvailableForDeliveryClaim(): bool
    {
        return $this->isDelivery()
            && $this->isClearedToShip()
            && $this->status === OrderStatus::Preparing
            && $this->delivery_driver_id === null;
    }

    public function isDeliveryClaimedPendingApproval(): bool
    {
        return $this->delivery_driver_id !== null
            && $this->delivery_approved_at === null
            && $this->status === OrderStatus::Preparing;
    }

    public function isDeliveryApprovedForDriver(?User $driver = null): bool
    {
        if ($this->delivery_approved_at === null || $this->delivery_driver_id === null) {
            return false;
        }

        if ($driver !== null) {
            return (int) $this->delivery_driver_id === (int) $driver->id;
        }

        return true;
    }

    public function hasDeliveryIssue(): bool
    {
        return $this->delivery_outcome !== null && $this->delivery_outcome->isIssue();
    }

    public function expectedDeliveryDistanceKm(): ?float
    {
        $pickup = $this->relationLoaded('storeLocation')
            ? $this->storeLocation
            : $this->storeLocation()->first();

        $pickup ??= StoreLocation::nearestTo($this->latitude, $this->longitude);

        return $pickup?->expectedDistanceKmTo($this->latitude, $this->longitude);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function paymentVerifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'payment_verified_by');
    }

    public function isPaid(): bool
    {
        return $this->payment_status === PaymentStatus::Verified;
    }

    /**
     * Whether a phone number someone typed is the one this order was placed with.
     *
     * Compared on the last nine digits so 09…, 9… and +963 9… all match.
     */
    public function phoneMatches(?string $phone): bool
    {
        $digits = fn (?string $value): string => preg_replace('/\D/', '', (string) $value);
        $typed = substr($digits($phone), -9);

        return strlen($typed) === 9 && str_ends_with($digits($this->customer_phone), $typed);
    }

    public function isCashOnDelivery(): bool
    {
        return $this->payment_method === PaymentMethod::CashOnDelivery;
    }

    /** A Sham Cash order still waiting for the customer to send (or correct) their transfer details. */
    public function canSubmitPayment(): bool
    {
        return $this->payment_method->isPaidUpfront()
            && $this->payment_status === PaymentStatus::Pending
            && $this->status === OrderStatus::PendingPayment;
    }

    /** The customer has sent transfer details that staff have not checked yet. */
    public function isAwaitingPaymentReview(): bool
    {
        return $this->canSubmitPayment() && filled($this->payment_reference);
    }

    /** Sham Cash must be verified before goods leave; cash is collected when they arrive. */
    public function isClearedToShip(): bool
    {
        return $this->isPaid() || $this->isCashOnDelivery();
    }

    public function holdsStock(): bool
    {
        return $this->stock_reserved_at !== null && $this->status->holdsStock();
    }

    #[Scope]
    protected function reservationExpired(Builder $query): void
    {
        // An order with transfer details waits for staff to check them rather than
        // expiring: the customer may well have paid already.
        $query->whereNotNull('stock_reserved_at')
            ->where('payment_status', PaymentStatus::Pending)
            ->where('status', OrderStatus::PendingPayment)
            ->whereNull('payment_reference')
            ->whereNotNull('reservation_expires_at')
            ->where('reservation_expires_at', '<=', now());
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function customerEmail(): ?string
    {
        return $this->customer_email ?: $this->user?->email;
    }

    public function isCompleted(): bool
    {
        return in_array($this->status, [OrderStatus::Completed, OrderStatus::Delivered], true);
    }

    /**
     * Distinct products purchased in this order that have not yet been reviewed
     * by the user/customer.
     */
    public function unreviewedProducts(): Collection
    {
        $productIds = $this->items()->pluck('product_id')->unique()->filter()->values();

        if ($productIds->isEmpty()) {
            return collect();
        }

        $reviewedProductIds = Review::query()
            ->whereIn('product_id', $productIds)
            ->where(function (Builder $query) {
                $query->where('order_id', $this->id);
                if ($this->user_id) {
                    $query->orWhere('user_id', $this->user_id);
                }
                if ($email = $this->customerEmail()) {
                    $query->orWhere('customer_email', $email);
                }
            })
            ->pluck('product_id')
            ->unique();

        $unreviewedIds = $productIds->diff($reviewedProductIds);

        if ($unreviewedIds->isEmpty()) {
            return collect();
        }

        return Product::whereIn('id', $unreviewedIds)->get();
    }

    /**
     * The order number doubles as part of what lets a customer find their order, so the
     * random part is long enough that it cannot be guessed by counting through a day.
     */
    public static function generateOrderNumber(): string
    {
        // No 0/O or 1/I, so the number survives being read out over the phone.
        $alphabet = '23456789ABCDEFGHJKLMNPQRSTUVWXYZ';
        $suffix = '';

        for ($i = 0; $i < 6; $i++) {
            $suffix .= $alphabet[random_int(0, strlen($alphabet) - 1)];
        }

        return 'SF-'.now()->format('ymd').'-'.$suffix;
    }
}
