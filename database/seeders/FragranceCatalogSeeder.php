<?php

namespace Database\Seeders;

use App\Enums\FragranceConcentration;
use App\Enums\FragranceGender;
use App\Enums\ProductType;
use App\Models\Category;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Database\Seeder;
use Illuminate\Support\Str;

/**
 * A starter catalogue of house fragrances, one bottle size each.
 *
 * Names, notes and prices are placeholders for staff to replace with the real range; they
 * exist so a fresh install shows a working shop rather than an empty grid.
 */
class FragranceCatalogSeeder extends Seeder
{
    public function run(): void
    {
        $inventory = app(InventoryService::class);

        $categories = collect([
            'women' => ['name_ar' => 'عطور نسائية', 'name_en' => 'Women'],
            'men' => ['name_ar' => 'عطور رجالية', 'name_en' => 'Men'],
            'oud' => ['name_ar' => 'عود وبخور', 'name_en' => 'Oud'],
        ])->map(fn (array $names, string $slug) => Category::updateOrCreate(
            ['slug' => $slug],
            [...$names, 'is_active' => true],
        ));

        $fragrances = [
            [
                'name_ar' => 'ورد دمشقي', 'name_en' => 'Damask Rose',
                'description_ar' => 'باقة من الورد الدمشقي على قاعدة ناعمة من المسك الأبيض.',
                'description_en' => 'A bouquet of Damask rose resting on soft white musk.',
                'gender' => FragranceGender::Women, 'concentration' => FragranceConcentration::EauDeParfum,
                'notes' => ['top' => ['برغموت، ليتشي', 'Bergamot, Lychee'], 'heart' => ['ورد دمشقي، فاوانيا', 'Damask rose, Peony'], 'base' => ['مسك أبيض، أرز', 'White musk, Cedar']],
                'ml' => 100, 'price' => 520000, 'categories' => ['women'],
            ],
            [
                'name_ar' => 'ليالي العنبر', 'name_en' => 'Amber Nights',
                'description_ar' => 'عنبر دافئ مع الفانيلا والتوابل، لسهرات الشتاء.',
                'description_en' => 'Warm amber with vanilla and spice, made for winter evenings.',
                'gender' => FragranceGender::Unisex, 'concentration' => FragranceConcentration::Parfum,
                'notes' => ['top' => ['زعفران، هيل', 'Saffron, Cardamom'], 'heart' => ['عنبر، لبان', 'Amber, Frankincense'], 'base' => ['فانيلا، باتشولي', 'Vanilla, Patchouli']],
                'ml' => 100, 'price' => 690000, 'categories' => ['women', 'men'],
            ],
            [
                'name_ar' => 'عود الشام', 'name_en' => 'Sham Oud',
                'description_ar' => 'عود عميق مع لمسة من الورد والجلد.',
                'description_en' => 'Deep oud with a touch of rose and leather.',
                'gender' => FragranceGender::Men, 'concentration' => FragranceConcentration::EauDeParfum,
                'notes' => ['top' => ['فلفل وردي، زعفران', 'Pink pepper, Saffron'], 'heart' => ['عود، ورد', 'Oud, Rose'], 'base' => ['جلد، صندل', 'Leather, Sandalwood']],
                'ml' => 100, 'price' => 750000, 'categories' => ['men', 'oud'],
            ],
            [
                'name_ar' => 'نسيم الحمضيات', 'name_en' => 'Citrus Breeze',
                'description_ar' => 'انتعاش الليمون والنعناع لأيام الصيف.',
                'description_en' => 'Lemon and mint freshness for summer days.',
                'gender' => FragranceGender::Men, 'concentration' => FragranceConcentration::EauDeToilette,
                'notes' => ['top' => ['ليمون، جريب فروت', 'Lemon, Grapefruit'], 'heart' => ['نعناع، لافندر', 'Mint, Lavender'], 'base' => ['فيتيفر، خشب الأرز', 'Vetiver, Cedarwood']],
                'ml' => 100, 'price' => 390000, 'categories' => ['men'],
            ],
            [
                'name_ar' => 'حرير الفانيلا', 'name_en' => 'Vanilla Silk',
                'description_ar' => 'فانيلا كريمية مع زهر البرتقال، ناعمة وتدوم طويلاً.',
                'description_en' => 'Creamy vanilla with orange blossom, soft and long-lasting.',
                'gender' => FragranceGender::Women, 'concentration' => FragranceConcentration::EauDeParfum,
                'notes' => ['top' => ['كمثرى، زهر البرتقال', 'Pear, Orange blossom'], 'heart' => ['ياسمين، براليه', 'Jasmine, Praline'], 'base' => ['فانيلا، تونكا', 'Vanilla, Tonka bean']],
                'ml' => 50, 'price' => 320000, 'categories' => ['women'],
            ],
            [
                'name_ar' => 'مسك الياسمين', 'name_en' => 'Jasmine Musk',
                'description_ar' => 'زيت عطري مركّز من الياسمين والمسك، بدون كحول.',
                'description_en' => 'A concentrated, alcohol-free oil of jasmine and musk.',
                'gender' => FragranceGender::Unisex, 'concentration' => FragranceConcentration::PerfumeOil,
                'notes' => ['top' => ['ياسمين', 'Jasmine'], 'heart' => ['مسك أبيض', 'White musk'], 'base' => ['عنبر', 'Amber']],
                'ml' => 12, 'price' => 150000, 'categories' => ['oud'],
            ],
            [
                'name_ar' => 'زعفران مخملي', 'name_en' => 'Velvet Saffron',
                'description_ar' => 'توقيع سافيورا الفاخر: خيوط الزعفران الملكي مع الورد المخملي وخشب الكشمير.',
                'description_en' => 'Saffiora signature extrait: royal saffron threads layered over velvet rose and cashmere wood.',
                'gender' => FragranceGender::Unisex, 'concentration' => FragranceConcentration::Parfum,
                'notes' => ['top' => ['زعفران ملكي، برغموت', 'Royal saffron, Bergamot'], 'heart' => ['ورد مخملي، بخور', 'Velvet rose, Incense'], 'base' => ['خشب الكشمير، عنبر ذهبي', 'Cashmere wood, Golden amber']],
                'ml' => 100, 'price' => 820000, 'categories' => ['women', 'men', 'oud'],
            ],
            [
                'name_ar' => 'جلد منتصف الليل', 'name_en' => 'Midnight Leather',
                'description_ar' => 'جلد فاخر مدخّن مع الهيل الأسود والتونكا، حضور قوي يدوم طوال الليل.',
                'description_en' => 'Smoked luxury leather with black cardamom and tonka bean, crafted for lasting presence.',
                'gender' => FragranceGender::Men, 'concentration' => FragranceConcentration::EauDeParfum,
                'notes' => ['top' => ['هيل أسود، جوزة الطيب', 'Black cardamom, Nutmeg'], 'heart' => ['جلد فاخر، سوسن', 'Fine leather, Iris'], 'base' => ['تونكا، عود مدخّن، عنبر', 'Tonka bean, Smoked oud, Amber']],
                'ml' => 100, 'price' => 640000, 'categories' => ['men', 'oud'],
            ],
        ];

        foreach ($fragrances as $index => $fragrance) {
            $slug = Str::slug($fragrance['name_en']);

            $product = Product::updateOrCreate(
                ['slug' => $slug],
                [
                    'name_ar' => $fragrance['name_ar'],
                    'name_en' => $fragrance['name_en'],
                    'description_ar' => $fragrance['description_ar']." ({$fragrance['ml']} مل)",
                    'description_en' => $fragrance['description_en']." ({$fragrance['ml']} ml)",
                    'brand' => 'Saffiora',
                    'gender' => $fragrance['gender'],
                    'concentration' => $fragrance['concentration'],
                    'notes' => collect($fragrance['notes'])->map(fn (array $pair) => ['ar' => $pair[0], 'en' => $pair[1]])->all(),
                    'type' => ProductType::Regular,
                    'price' => $fragrance['price'],
                    'sku' => 'SF-'.str_pad((string) ($index + 1), 3, '0', STR_PAD_LEFT),
                    'options' => null,
                    'is_active' => true,
                    'sort_order' => $index,
                ],
            );

            $product->categories()->sync($categories->only($fragrance['categories'])->pluck('id'));

            if ($inventory->for($product)->current_stock === 0) {
                $inventory->restock($product, 40, null, 'Starter stock');
            }

            $imagePath = database_path("seeders/assets/fragrances/{$slug}.jpg");
            if (! app()->runningUnitTests() && ! $product->hasMedia('primary_image') && is_file($imagePath)) {
                $product->addMedia($imagePath)
                    ->preservingOriginal()
                    ->toMediaCollection('primary_image', config('filesystems.media_disk', 'public'));
            }
        }
    }
}
