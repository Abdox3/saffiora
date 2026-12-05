<?php

namespace App\Enums;

enum StockMovementType: string
{
    case Restock = 'restock';
    case Sale = 'sale';
    case Damage = 'damage';
    case Return_ = 'return';
    case Adjustment = 'adjustment';
    case Reservation = 'reservation';
    case ReservationRelease = 'reservation_release';

    public function label(): string
    {
        return __('naqsha.stock_movement.'.$this->value);
    }

    /** Whether this movement changes physical stock on hand. */
    public function affectsOnHand(): bool
    {
        return in_array($this, [
            self::Restock,
            self::Sale,
            self::Damage,
            self::Return_,
            self::Adjustment,
        ], true);
    }

    /** Whether this movement changes the amount promised to unfulfilled orders. */
    public function affectsReserved(): bool
    {
        return in_array($this, [
            self::Reservation,
            self::ReservationRelease,
            self::Sale,
        ], true);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
