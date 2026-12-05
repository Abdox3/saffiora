<?php

namespace App\Enums;

enum OrderStatus: string
{
    case PendingPayment = 'pending_payment';
    case Preparing = 'preparing';
    case Delivering = 'delivering';
    case Completed = 'completed';
    case Cancelled = 'cancelled';
    case Paid = 'paid';
    case Packed = 'packed';
    case OutForDelivery = 'out_for_delivery';
    case Delivered = 'delivered';
    case Returned = 'returned';

    public function label(): string
    {
        return match ($this) {
            self::PendingPayment => __('naqsha.order_status.pending_payment'),
            self::Preparing => __('naqsha.order_status.preparing'),
            self::Delivering, self::OutForDelivery => __('naqsha.order_status.delivering'),
            self::Completed, self::Delivered => __('naqsha.order_status.completed'),
            self::Cancelled => __('naqsha.order_status.cancelled'),
            self::Paid => __('naqsha.order_status.paid'),
            self::Packed => __('naqsha.order_status.packed'),
            self::Returned => __('naqsha.order_status.returned'),
        };
    }

    public function color(): string
    {
        return match ($this) {
            self::PendingPayment => 'warning',
            self::Paid, self::Preparing, self::Packed => 'info',
            self::Delivering, self::OutForDelivery => 'primary',
            self::Completed, self::Delivered => 'success',
            self::Cancelled, self::Returned => 'danger',
        };
    }

    /** Statuses where stock is still committed to the order. */
    public function holdsStock(): bool
    {
        return ! in_array($this, [self::Cancelled, self::Returned], true);
    }

    public static function options(): array
    {
        return [
            self::PendingPayment->value => self::PendingPayment->label(),
            self::Preparing->value => self::Preparing->label(),
            self::Delivering->value => self::Delivering->label(),
            self::Completed->value => self::Completed->label(),
            self::Cancelled->value => self::Cancelled->label(),
        ];
    }
}
