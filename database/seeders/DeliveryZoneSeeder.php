<?php

namespace Database\Seeders;

use App\Models\DeliveryZone;
use Illuminate\Database\Seeder;

class DeliveryZoneSeeder extends Seeder
{
    public function run(): void
    {
        $areas = [
            ['area_name_ar' => 'الفرقان', 'area_name_en' => 'Al-Furqan', 'base_fee' => 15000],
            ['area_name_ar' => 'الموكامبو', 'area_name_en' => 'Mogambo', 'base_fee' => 15000],
            ['area_name_ar' => 'السريان', 'area_name_en' => 'Al-Suryan', 'base_fee' => 15000],
            ['area_name_ar' => 'شهباء الجديدة', 'area_name_en' => 'New Shahba', 'base_fee' => 20000],
            ['area_name_ar' => 'حلب الجديدة', 'area_name_en' => 'New Aleppo', 'base_fee' => 20000],
            ['area_name_ar' => 'العزيزية', 'area_name_en' => 'Aziziyah', 'base_fee' => 18000],
            ['area_name_ar' => 'سيف الدولة', 'area_name_en' => 'Saif al-Dawla', 'base_fee' => 18000],
        ];

        foreach ($areas as $index => $area) {
            DeliveryZone::updateOrCreate(
                ['area_name_ar' => $area['area_name_ar']],
                array_merge($area, [
                    'city_ar' => 'حلب',
                    'city_en' => 'Aleppo',
                    'is_active' => true,
                    'sort_order' => $index,
                ]),
            );
        }
    }
}
