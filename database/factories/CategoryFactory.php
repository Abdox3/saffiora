<?php

namespace Database\Factories;

use App\Models\Category;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Category> */
class CategoryFactory extends Factory
{
    protected $model = Category::class;

    public function definition(): array
    {
        $nameAr = 'قسم '.$this->faker->words(2, true);
        $nameEn = 'Category '.$this->faker->words(2, true);

        return [
            'name_ar' => $nameAr,
            'name_en' => $nameEn,
            'slug' => Str::slug($nameEn.'-'.Str::random(5)),
            'description_ar' => $this->faker->sentence(),
            'description_en' => $this->faker->sentence(),
            'parent_id' => null,
            'sort_order' => 0,
            'is_active' => true,
        ];
    }

    public function subCategory(?Category $parent = null): static
    {
        return $this->state(fn () => [
            'parent_id' => $parent?->id ?? Category::factory()->create()->id,
        ]);
    }
}
