<?php

namespace App\Enums;

/** Who a fragrance is marketed to — the first filter most perfume shoppers reach for. */
enum FragranceGender: string
{
    case Women = 'women';
    case Men = 'men';
    case Unisex = 'unisex';

    public function label(): string
    {
        return __('naqsha.fragrance.gender.'.$this->value);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
