<?php

namespace Database\Factories;

use App\Models\Product;
use App\Models\RecommendationSet;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Collection;

/** @extends Factory<RecommendationSet> */
class RecommendationSetFactory extends Factory
{
    protected $model = RecommendationSet::class;

    public function definition(): array
    {
        return [
            'name_ar' => 'مجموعة تجريبية',
            'name_en' => 'Test set',
            'discount_percent' => 10,
            'is_active' => true,
        ];
    }

    /** @param  Collection<int, Product>  $products */
    public function withItems(Collection $products): static
    {
        return $this->afterCreating(function (RecommendationSet $set) use ($products) {
            foreach ($products->values() as $index => $product) {
                $set->items()->create([
                    'hospitality_item_product_id' => $product->id,
                    'quantity' => $product->minOrderQty(),
                    'sort_order' => $index,
                ]);
            }
        });
    }
}
