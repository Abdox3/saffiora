<?php

namespace App\Enums;

/** How strong the fragrance is, which is what decides how long it lasts on skin. */
enum FragranceConcentration: string
{
    case Parfum = 'parfum';
    case EauDeParfum = 'edp';
    case EauDeToilette = 'edt';
    case EauDeCologne = 'edc';
    case PerfumeOil = 'oil';
    case BodyMist = 'mist';

    public function label(): string
    {
        return __('naqsha.fragrance.concentration.'.$this->value);
    }

    public static function options(): array
    {
        return collect(self::cases())->mapWithKeys(fn (self $c) => [$c->value => $c->label()])->all();
    }
}
