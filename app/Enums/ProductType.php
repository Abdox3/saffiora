<?php

namespace App\Enums;

enum ProductType: string
{
    case Can = 'can';
    case HospitalityItem = 'hospitality_item';
    case Regular = 'regular';

    public function label(): string
    {
        return match ($this) {
            self::Can => __('naqsha.product_type.can'),
            self::HospitalityItem => __('naqsha.product_type.hospitality_item'),
            self::Regular => __('naqsha.product_type.regular'),
        };
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
