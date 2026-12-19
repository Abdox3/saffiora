<?php

namespace Tests\Feature;

use App\Enums\ProductType;
use App\Models\Product;
use App\Services\Inventory\InventoryService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductLongDescriptionTest extends TestCase
{
    use RefreshDatabase;

    public function test_product_page_renders_short_description_and_html_css_long_description_while_stripping_scripts(): void
    {
        $product = Product::create([
            'type' => ProductType::Regular,
            'name_ar' => 'عطر الفخامة',
            'name_en' => 'Luxury Scent',
            'slug' => 'luxury-scent',
            'description_ar' => 'وصف مختصر يظهر بجانب السعر.',
            'long_description_ar' => '<style>.story-box { color: #b45309; }</style><div class="story-box"><h3>قصة العطر</h3><img src="https://example.com/bottle.jpg" alt="bottle"><video controls><source src="https://example.com/promo.mp4" type="video/mp4"></video></div><script>alert("xss")</script>',
            'price' => 450000,
            'cost_price' => 200000,
            'is_active' => true,
            'is_unlimited_stock' => true,
        ]);

        app(InventoryService::class)->for($product)->update(['current_stock' => 10]);

        $response = $this->get(route('storefront.product', ['slug' => $product->slug]))->assertOk();

        $response->assertSee('وصف مختصر يظهر بجانب السعر.');
        $response->assertSee('<style>.story-box { color: #b45309; }</style>', false);
        $response->assertSee('<div class="story-box"><h3>قصة العطر</h3>', false);
        $response->assertSee('https://example.com/promo.mp4', false);
        $response->assertDontSee('<script>alert("xss")</script>', false);
    }
}
