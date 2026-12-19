<?php

namespace App\Services\Orders;

use App\Enums\DeliveryOutcome;
use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Mail\OrderStatusChangedMail;
use App\Mail\ProductReviewInvitationMail;
use App\Models\Order;
use App\Models\User;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Mail;

class OrderWorkflowService
{
    public function __construct(
        protected InventoryService $inventory,
        protected AnalyticsRecorder $analytics,
    ) {}

    /**
     * The customer sends their Sham Cash transfer details.
     *
     * This only records what they sent. The order stays awaiting payment until staff match
     * the transfer against the merchant dashboard — a typed reference proves nothing — and
     * an order that is no longer waiting for a transfer is left untouched.
     */
    public function submitPayment(Order $order, ?string $reference = null, ?string $receipt = null): Order
    {
        if (! $order->canSubmitPayment()) {
            return $order;
        }

        $order->forceFill([
            'payment_reference' => $reference ?: $order->payment_reference,
            'payment_receipt' => $receipt ?: $order->payment_receipt,
        ])->save();

        $this->analytics->record('payment_submitted', [
            'order_id' => $order->id,
            'properties' => ['method' => $order->payment_method->value, 'total' => $order->total],
        ]);

        return $order->refresh();
    }

    /**
     * Admin approves and verifies the payment.
     */
    public function approvePayment(Order $order, ?User $verifier = null, ?string $reference = null): Order
    {
        DB::transaction(function () use ($order, $verifier, $reference) {
            $order->forceFill([
                'payment_status' => PaymentStatus::Verified,
                'payment_verified_at' => now(),
                'payment_verified_by' => $verifier?->id,
                'payment_reference' => $reference ?: $order->payment_reference,
                // Verified payment removes expiry: stock reservation is permanent.
                'reservation_expires_at' => null,
                'status' => OrderStatus::Preparing,
            ])->save();
        });

        $this->sendStatusEmail($order);

        $this->analytics->record('payment_verified', [
            'order_id' => $order->id,
            'properties' => ['method' => $order->payment_method->value, 'total' => $order->total],
        ]);

        return $order->refresh();
    }

    /**
     * Admin rejects the payment with a mandatory reason.
     */
    public function rejectPayment(Order $order, string $reason, ?User $verifier = null): Order
    {
        DB::transaction(function () use ($order, $reason, $verifier) {
            $this->inventory->release($order, $reason);

            $order->forceFill([
                'payment_status' => PaymentStatus::Failed,
                'payment_verified_by' => $verifier?->id,
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'rejection_reason' => $reason,
                'cancellation_reason' => $reason,
            ])->save();
        });

        $this->sendStatusEmail($order, $reason);

        $this->analytics->record('payment_rejected', [
            'order_id' => $order->id,
            'properties' => ['reason' => $reason],
        ]);

        return $order->refresh();
    }

    /**
     * Delivery driver submits that they are coming to pick up this order.
     * Uses a row lock so once one driver claims an order, no other driver can claim it.
     *
     * @throws \DomainException
     */
    public function claimForDelivery(Order $order, User $driver): Order
    {
        return DB::transaction(function () use ($order, $driver) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if (! $locked->isDelivery() || ! $locked->isClearedToShip() || $locked->status !== OrderStatus::Preparing) {
                throw new \DomainException(__('naqsha.delivery.errors.not_available'));
            }

            if ($locked->delivery_driver_id !== null) {
                throw new \DomainException(__('naqsha.delivery.errors.already_claimed'));
            }

            $locked->forceFill([
                'delivery_driver_id' => $driver->id,
                'delivery_claimed_at' => now(),
                'delivery_approved_at' => null,
                'delivery_approved_by' => null,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Release an unapproved delivery claim (by the claiming driver or by an admin).
     *
     * @throws \DomainException
     */
    public function releaseDeliveryClaim(Order $order): Order
    {
        return DB::transaction(function () use ($order) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->delivery_approved_at !== null) {
                throw new \DomainException(__('naqsha.delivery.errors.already_approved'));
            }

            $locked->forceFill([
                'delivery_driver_id' => null,
                'delivery_claimed_at' => null,
            ])->save();

            return $locked->refresh();
        });
    }

    /**
     * Admin approves handing over the order to the claiming delivery driver.
     * Moves order status to Delivering ("with delivery guy") and reveals client phone to that driver.
     *
     * @throws \DomainException
     */
    public function approveDeliveryHandover(Order $order, User $admin): Order
    {
        DB::transaction(function () use ($order, $admin) {
            /** @var Order $locked */
            $locked = Order::query()->whereKey($order->id)->lockForUpdate()->firstOrFail();

            if ($locked->delivery_driver_id === null) {
                throw new \DomainException(__('naqsha.delivery.errors.no_driver_assigned'));
            }

            $locked->forceFill([
                'delivery_approved_at' => now(),
                'delivery_approved_by' => $admin->id,
                'status' => OrderStatus::Delivering,
            ])->save();

            if (! $locked->stock_committed_at) {
                $this->inventory->commitSale($locked);
            }
        });

        $order->refresh();
        $this->sendStatusEmail($order);

        $this->analytics->record('order_delivering', [
            'order_id' => $order->id,
            'properties' => [
                'delivery_zone_id' => $order->delivery_zone_id,
                'delivery_driver_id' => $order->delivery_driver_id,
            ],
        ]);

        return $order;
    }

    /**
     * Assigned driver reports the delivery outcome after reaching the customer.
     *
     * @throws \DomainException
     */
    public function recordDeliveryOutcome(Order $order, User $driver, DeliveryOutcome $outcome, ?string $note = null): Order
    {
        if (! $order->isDeliveryApprovedForDriver($driver)) {
            throw new \DomainException(__('naqsha.delivery.errors.not_approved_for_driver'));
        }

        if ($order->status !== OrderStatus::Delivering) {
            throw new \DomainException(__('naqsha.delivery.errors.invalid_status_for_outcome'));
        }

        if ($outcome === DeliveryOutcome::Delivered) {
            $order->forceFill([
                'delivery_outcome' => DeliveryOutcome::Delivered,
                'delivery_issue_note' => null,
                'delivery_issue_reported_at' => null,
            ])->save();

            return $this->markCompleted($order, $driver);
        }

        $order->forceFill([
            'delivery_outcome' => $outcome,
            'delivery_issue_note' => filled($note) ? trim($note) : null,
            'delivery_issue_reported_at' => now(),
        ])->save();

        $this->analytics->record('delivery_issue_reported', [
            'order_id' => $order->id,
            'properties' => [
                'outcome' => $outcome->value,
                'driver_id' => $driver->id,
                'note' => $order->delivery_issue_note,
            ],
        ]);

        return $order->refresh();
    }

    /**
     * Admin changes status to delivering (when package is sent for a delivery order).
     */
    public function markDelivering(Order $order): Order
    {
        DB::transaction(function () use ($order) {
            $order->status = OrderStatus::Delivering;
            $order->save();

            // Commit stock as goods physically depart for delivery
            $this->inventory->commitSale($order);
        });

        $this->sendStatusEmail($order);

        $this->analytics->record('order_delivering', [
            'order_id' => $order->id,
            'properties' => ['delivery_zone_id' => $order->delivery_zone_id],
        ]);

        return $order->refresh();
    }

    /**
     * Admin marks the order complete after delivery or pickup.
     *
     * For cash on delivery this is also the moment the money changes hands, so the payment
     * is recorded as collected by whoever closes the order.
     */
    public function markCompleted(Order $order, ?User $collector = null): Order
    {
        DB::transaction(function () use ($order, $collector) {
            $order->status = OrderStatus::Completed;
            $this->recordCashCollected($order, $collector);
            $order->save();

            if (! $order->stock_committed_at) {
                $this->inventory->commitSale($order);
            }
        });

        $this->sendStatusEmail($order);
        $this->sendReviewInvitationEmail($order);

        $this->analytics->record('order_completed', [
            'order_id' => $order->id,
            'properties' => ['total' => $order->total],
        ]);

        return $order->refresh();
    }

    public function verifyPayment(Order $order, ?User $verifier = null, ?string $reference = null): Order
    {
        return $this->approvePayment($order, $verifier, $reference);
    }

    public function changeStatus(Order $order, OrderStatus $status, ?User $changedBy = null): Order
    {
        DB::transaction(function () use ($order, $status, $changedBy) {
            $previous = $order->status;
            $order->status = $status;

            if (in_array($status, [OrderStatus::Completed, OrderStatus::Delivered], true)) {
                $this->recordCashCollected($order, $changedBy);
            }

            $order->save();

            // Goods physically leave the shelf when packed or delivering
            if (in_array($status, [OrderStatus::Packed, OrderStatus::Delivering, OrderStatus::OutForDelivery, OrderStatus::Completed], true)
                && ! $order->stock_committed_at) {
                $this->inventory->commitSale($order);
            }

            if (in_array($status, [OrderStatus::Returned, OrderStatus::Cancelled], true) && ! in_array($previous, [OrderStatus::Returned, OrderStatus::Cancelled], true)) {
                $this->inventory->release($order, $status->label());
            }
        });

        $this->sendStatusEmail($order);

        if (in_array($status, [OrderStatus::Completed, OrderStatus::Delivered], true)) {
            $this->sendReviewInvitationEmail($order);
        }

        return $order->refresh();
    }

    public function cancel(Order $order, ?string $reason = null): Order
    {
        DB::transaction(function () use ($order, $reason) {
            $this->inventory->release($order, $reason);

            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancellation_reason' => $reason,
            ])->save();
        });

        $this->sendStatusEmail($order, $reason);

        $this->analytics->record('order_cancelled', [
            'order_id' => $order->id,
            'properties' => ['reason' => $reason],
        ]);

        return $order;
    }

    /** Release reservations whose payment window has passed, so stock is not held hostage. */
    public function releaseExpiredReservations(): int
    {
        $released = 0;

        Order::reservationExpired()->each(function (Order $order) use (&$released) {
            $this->cancel($order, __('naqsha.checkout.reservation_expired_reason'));
            $released++;
        });

        return $released;
    }

    /** Cash on delivery is paid the moment the order is handed over. */
    protected function recordCashCollected(Order $order, ?User $collector): void
    {
        if (! $order->isCashOnDelivery() || $order->isPaid()) {
            return;
        }

        $order->forceFill([
            'payment_status' => PaymentStatus::Verified,
            'payment_verified_at' => now(),
            'payment_verified_by' => $collector?->id,
        ]);
    }

    protected function sendStatusEmail(Order $order, ?string $reason = null): void
    {
        $email = $order->customerEmail();
        if (! $email) {
            return;
        }

        try {
            Mail::to($email)->send(new OrderStatusChangedMail($order, $reason));
        } catch (\Throwable $e) {
            Log::warning("Failed to send order status email for #{$order->order_number}: ".$e->getMessage());
        }
    }

    protected function sendReviewInvitationEmail(Order $order): void
    {
        $email = $order->customerEmail();
        if (! $email) {
            return;
        }

        $unreviewed = $order->unreviewedProducts();
        if ($unreviewed->isEmpty()) {
            return;
        }

        try {
            Mail::to($email)->send(new ProductReviewInvitationMail($order, $unreviewed));
        } catch (\Throwable $e) {
            Log::warning("Failed to send review invitation email for #{$order->order_number}: ".$e->getMessage());
        }
    }
}
