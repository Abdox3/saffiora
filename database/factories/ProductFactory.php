<?php

namespace Database\Factories;

use App\Enums\ProductType;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Eloquent\Factories\Factory;
use Illuminate\Support\Str;

/** @extends Factory<Product> */
class ProductFactory extends Factory
{
    protected $model = Product::class;

    public function definition(): array
    {
        return [
            'name_ar' => 'صنف '.Str::random(4),
            'name_en' => 'Item '.Str::random(4),
            'slug' => Str::slug('item-'.Str::random(8)),
            'type' => ProductType::HospitalityItem,
            'price' => $this->faker->numberBetween(20000, 90000),
            'sku' => strtoupper(Str::random(8)),
            'is_active' => true,
        ];
    }

    public function can(int $capacity = 4): static
    {
        return $this->state(fn () => [
            'name_ar' => 'علبة '.Str::random(4),
            'name_en' => 'Can '.Str::random(4),
            'type' => ProductType::Can,
            'price' => $this->faker->numberBetween(120000, 260000),
        ])->afterCreating(fn (Product $product) => $product->canSpec()->create([
            'max_hospitality_items' => $capacity,
            'material_ar' => 'خشب',
            'material_en' => 'Wood',
        ]));
    }

    public function withStock(int $quantity = 50): static
    {
        return $this->afterCreating(function (Product $product) use ($quantity) {
            app(InventoryService::class)->restock($product, $quantity, null, 'test');
        });
    }

    /** A product the customer has to pick a size for before buying. */
    public function withSizes(array $sizes = ['50 ml', '100 ml']): static
    {
        return $this->state(fn () => [
            'options' => [[
                'name_ar' => 'الحجم',
                'name_en' => 'Size',
                'values' => collect($sizes)->map(fn (string $label) => [
                    'value_ar' => str_replace('ml', 'مل', $label),
                    'value_en' => $label,
                ])->all(),
            ]],
        ]);
    }

    public function regular(): static
    {
        return $this->state(fn () => [
            'name_ar' => 'منتج '.Str::random(4),
            'name_en' => 'Product '.Str::random(4),
            'type' => ProductType::Regular,
            'price' => $this->faker->numberBetween(50000, 150000),
        ]);
    }

    public function withCustomFields(array $fields = []): static
    {
        return $this->state(fn () => [
            'custom_fields' => empty($fields) ? [
                [
                    'key' => 'custom_name',
                    'label_ar' => 'الاسم المخصص',
                    'label_en' => 'Custom Name',
                    'type' => 'text',
                    'required' => true,
                ],
            ] : $fields,
        ]);
    }

    public function minOrder(int $minimum): static
    {
        return $this->state(fn () => ['min_order_qty' => $minimum]);
    }
}
