<?php

namespace App\Enums;

use App\Support\ShamCash;

enum PaymentMethod: string
{
    case CashOnDelivery = 'cash_on_delivery';
    case ShamCash = 'sham_cash';

    public function label(): string
    {
        return __('naqsha.payment_method.'.$this->value);
    }

    /**
     * Whether the customer pays before the order ships.
     *
     * Sham Cash is transferred up front and verified by staff; cash is handed to the
     * courier (or paid at the counter on pickup), so it is only collected at the end.
     */
    public function isPaidUpfront(): bool
    {
        return $this === self::ShamCash;
    }

    /**
     * Methods a customer can actually complete right now.
     *
     * @return list<self>
     */
    public static function available(): array
    {
        return array_values(array_filter(
            self::cases(),
            fn (self $method) => $method !== self::ShamCash || ShamCash::isConfigured(),
        ));
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
