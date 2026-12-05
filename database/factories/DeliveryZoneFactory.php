<?php

namespace Database\Factories;

use App\Models\DeliveryZone;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<DeliveryZone> */
class DeliveryZoneFactory extends Factory
{
    protected $model = DeliveryZone::class;

    public function definition(): array
    {
        return [
            'city_ar' => 'حلب',
            'city_en' => 'Aleppo',
            'area_name_ar' => 'منطقة '.Str::random(4),
            'area_name_en' => 'Area '.Str::random(4),
            'base_fee' => 15000,
            'is_active' => true,
        ];
    }
}
