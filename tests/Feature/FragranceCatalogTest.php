<?php

namespace Tests\Feature;

use App\Enums\FragranceConcentration;
use App\Enums\FragranceGender;
use App\Enums\ProductType;
use App\Livewire\Storefront\Home;
use App\Livewire\Storefront\ProductPage;
use App\Models\Product;
use Database\Seeders\FragranceCatalogSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class FragranceCatalogTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_womens_filter_shows_womens_and_unisex_fragrances(): void
    {
        $women = Product::factory()->regular()->withStock(5)->create(['name_ar' => 'ورد', 'gender' => FragranceGender::Women]);
        $unisex = Product::factory()->regular()->withStock(5)->create(['name_ar' => 'عنبر', 'gender' => FragranceGender::Unisex]);
        $men = Product::factory()->regular()->withStock(5)->create(['name_ar' => 'جلد', 'gender' => FragranceGender::Men]);

        Livewire::test(Home::class)
            ->call('filterGender', 'women')
            ->assertSet('gender', 'women')
            ->assertSee($women->name)
            ->assertSee($unisex->name)
            ->assertDontSee($men->name)
            ->call('filterGender', 'not-a-gender')
            ->assertSet('gender', null)
            ->assertSee($men->name);
    }

    public function test_the_product_page_shows_brand_concentration_and_notes(): void
    {
        $product = Product::factory()->regular()->withStock(5)->create([
            'brand' => 'Saffiora',
            'concentration' => FragranceConcentration::EauDeParfum,
            'notes' => ['top' => ['ar' => 'برغموت، ليتشي', 'en' => 'Bergamot, Lychee']],
        ]);

        Livewire::test(ProductPage::class, ['slug' => $product->slug])
            ->assertSee('Saffiora')
            ->assertSee(FragranceConcentration::EauDeParfum->label())
            ->assertSee('برغموت')
            ->assertSee('ليتشي');

        $this->assertSame(['Bergamot', 'Lychee'], $product->noteList('top', 'en'));
    }

    public function test_can_fillings_stay_off_the_homepage_while_cans_are_switched_off(): void
    {
        $sweet = Product::factory()->withStock(5)->create(['name_ar' => 'راحة الحلقوم', 'type' => ProductType::HospitalityItem]);

        Livewire::test(Home::class)->assertDontSee($sweet->name_ar);
    }

    public function test_the_starter_catalogue_is_fragrances(): void
    {
        $this->seed(FragranceCatalogSeeder::class);

        $products = Product::query()->regular()->active()->get();

        $this->assertNotEmpty($products);
        $products->each(function (Product $product) {
            $this->assertNotNull($product->gender);
            $this->assertNotNull($product->concentration);
            $this->assertGreaterThan(0, (float) $product->price);
            $this->assertTrue($product->hasNotes());
        });
    }
}
