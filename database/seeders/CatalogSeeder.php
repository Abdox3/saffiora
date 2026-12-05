<?php

namespace Database\Seeders;

use App\Enums\ProductType;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

class CatalogSeeder extends Seeder
{
    public function run(): void
    {
        $inventory = app(InventoryService::class);

        $items = [
            ['name_ar' => 'ملبس اللوز', 'name_en' => 'Almond dragée', 'price' => 45000, 'stock' => 120],
            ['name_ar' => 'راحة الحلقوم بالفستق', 'name_en' => 'Pistachio Turkish delight', 'price' => 55000, 'stock' => 90],
            ['name_ar' => 'شوكولا داكنة', 'name_en' => 'Dark chocolate', 'price' => 60000, 'stock' => 75],
            ['name_ar' => 'تمر محشو بالجوز', 'name_en' => 'Walnut-stuffed dates', 'price' => 50000, 'stock' => 60],
            ['name_ar' => 'كاجو مملح', 'name_en' => 'Salted cashews', 'price' => 70000, 'stock' => 40],
            ['name_ar' => 'بسكويت بالسمسم', 'name_en' => 'Sesame biscuits', 'price' => 30000, 'stock' => 150, 'min' => 2],
            ['name_ar' => 'قهوة عربية مطحونة', 'name_en' => 'Ground Arabic coffee', 'price' => 65000, 'stock' => 55],
            ['name_ar' => 'مشكل مكسرات', 'name_en' => 'Mixed nuts', 'price' => 80000, 'stock' => 35],
        ];

        $itemModels = collect($items)->map(function (array $item, int $index) use ($inventory) {
            $product = Product::updateOrCreate(
                ['slug' => Str::slug($item['name_en'])],
                [
                    'name_ar' => $item['name_ar'],
                    'name_en' => $item['name_en'],
                    'type' => ProductType::HospitalityItem,
                    'price' => $item['price'],
                    'sku' => 'ITM-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'min_order_qty' => $item['min'] ?? null,
                    'is_active' => true,
                    'sort_order' => $index,
                ],
            );

            $stock = $inventory->for($product);
            $stock->update(['reorder_threshold' => 20, 'reorder_qty' => 100, 'unit_cost' => $item['price'] * 0.6]);

            if ($stock->current_stock === 0) {
                $inventory->restock($product, $item['stock'], $item['price'] * 0.6, 'رصيد افتتاحي');
            }

            return $product;
        });

        $cans = [
            ['name_ar' => 'علبة خشبية كبيرة', 'name_en' => 'Large wooden can', 'price' => 250000, 'capacity' => 5, 'stock' => 25],
            ['name_ar' => 'علبة خشبية متوسطة', 'name_en' => 'Medium wooden can', 'price' => 180000, 'capacity' => 3, 'stock' => 40],
            ['name_ar' => 'علبة خشبية صغيرة', 'name_en' => 'Small wooden can', 'price' => 120000, 'capacity' => 2, 'stock' => 60],
        ];

        foreach ($cans as $index => $can) {
            $product = Product::updateOrCreate(
                ['slug' => Str::slug($can['name_en'])],
                [
                    'name_ar' => $can['name_ar'],
                    'name_en' => $can['name_en'],
                    'description_ar' => 'علبة ضيافة خشبية مصنوعة يدوياً، تتّسع لـ '.$can['capacity'].' أصناف.',
                    'description_en' => 'A hand-made wooden hospitality can holding '.$can['capacity'].' items.',
                    'type' => ProductType::Can,
                    'price' => $can['price'],
                    'sku' => 'CAN-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'is_active' => true,
                    'sort_order' => $index,
                ],
            );

            $product->canSpec()->updateOrCreate([], [
                'max_hospitality_items' => $can['capacity'],
                'material_ar' => 'خشب الزان',
                'material_en' => 'Beech wood',
            ]);

            $stock = $inventory->for($product);
            // Wooden cans have the longest lead time, so their threshold sits higher.
            $stock->update(['reorder_threshold' => 10, 'reorder_qty' => 30, 'unit_cost' => $can['price'] * 0.55]);

            if ($stock->current_stock === 0) {
                $inventory->restock($product, $can['stock'], $can['price'] * 0.55, 'رصيد افتتاحي');
            }

            $this->seedSets($product, $itemModels, $can['capacity']);
        }
    }

    protected function seedSets(Product $can, $items, int $capacity): void
    {
        $sets = [
            ['name_ar' => 'مجموعة كلاسيكية', 'name_en' => 'Classic set', 'discount' => 5, 'picks' => [0, 1, 3, 6, 2]],
            ['name_ar' => 'مجموعة فاخرة', 'name_en' => 'Premium set', 'discount' => 8, 'picks' => [2, 4, 7, 1, 6]],
            ['name_ar' => 'مجموعة رمضان', 'name_en' => 'Ramadan set', 'discount' => 7, 'picks' => [3, 0, 6, 2, 1]],
        ];

        foreach ($sets as $index => $definition) {
            $set = RecommendationSet::updateOrCreate(
                ['can_product_id' => $can->id, 'name_ar' => $definition['name_ar']],
                [
                    'name_en' => $definition['name_en'],
                    'discount_percent' => $definition['discount'],
                    'is_active' => true,
                    'sort_order' => $index,
                ],
            );

            $set->items()->delete();

            // A set never overflows the can, but it may deliberately leave a slot free.
            // Each item is stocked at least at its own minimum order quantity.
            $used = 0;
            $position = 0;

            foreach ($definition['picks'] as $itemIndex) {
                $item = $items[$itemIndex];
                $quantity = $item->minOrderQty();

                if ($used + $quantity > $capacity) {
                    continue;
                }

                $set->items()->create([
                    'hospitality_item_product_id' => $item->id,
                    'quantity' => $quantity,
                    'sort_order' => $position++,
                ]);

                $used += $quantity;
            }
        }
    }
}
