<?php

namespace Tests\Feature;

use App\Enums\FragranceGender;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class SeoTest extends TestCase
{
    use RefreshDatabase;

    public function test_sitemap_xml_lists_active_storefront_urls_and_respects_cans_toggle(): void
    {
        $category = Category::factory()->create(['slug' => 'oud-perfumes', 'is_active' => true]);
        $inactiveCategory = Category::factory()->create(['slug' => 'hidden-cat', 'is_active' => false]);

        $product = Product::factory()->regular()->withStock(5)->create([
            'slug' => 'royal-amber',
            'gender' => FragranceGender::Women,
            'is_active' => true,
        ]);
        $inactiveProduct = Product::factory()->regular()->create([
            'slug' => 'draft-perfume',
            'is_active' => false,
        ]);
        $can = Product::factory()->can(4)->withStock(5)->create([
            'slug' => 'gift-can',
            'is_active' => true,
        ]);

        // Cans disabled by default
        $response = $this->get('/sitemap.xml')
            ->assertOk()
            ->assertHeader('Content-Type', 'application/xml; charset=UTF-8')
            ->assertSee('<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9"', false)
            ->assertSee(route('storefront.home'), false)
            ->assertSee(route('storefront.home', ['category' => $category->slug]), false)
            ->assertSee(route('storefront.home', ['for' => 'women']), false)
            ->assertSee(route('storefront.product', ['slug' => $product->slug]), false)
            ->assertDontSee($inactiveCategory->slug)
            ->assertDontSee($inactiveProduct->slug)
            ->assertDontSee(route('storefront.can', ['slug' => $can->slug]), false)
            ->assertDontSee('/cart')
            ->assertDontSee('/checkout')
            ->assertDontSee('/admin');

        $xml = simplexml_load_string($response->getContent());
        $this->assertNotFalse($xml, 'Sitemap XML must be well-formed');

        // Enable cans and confirm can URLs appear in sitemap
        AppSetting::set('cans_enabled', true);

        $this->get('/sitemap.xml')
            ->assertOk()
            ->assertSee(route('storefront.can', ['slug' => $can->slug]), false);
    }

    public function test_home_page_exposes_open_graph_canonical_favicons_and_store_json_ld(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.route('storefront.home').'">', false)
            ->assertSee('<meta property="og:type" content="website">', false)
            ->assertSee('<meta name="twitter:card" content="summary_large_image">', false)
            ->assertSee('<link rel="icon" type="image/svg+xml"', false)
            ->assertSee('"@type":"Store"', false)
            ->assertSee('"@type":"WebSite"', false)
            ->assertDontSee('unpkg.com/leaflet');
    }

    public function test_product_page_exposes_product_meta_open_graph_and_json_ld_with_reviews(): void
    {
        $product = Product::factory()->regular()->withStock(10)->create([
            'slug' => 'damask-oud',
            'name_ar' => 'عود دمشقي',
            'name_en' => 'Damask Oud',
            'description_ar' => 'عطر فاخر برائحة العود الدمشقي الأصيل.',
            'brand' => 'Saffiora',
            'price' => 350000,
        ]);

        $order = Order::factory()->create();
        Review::create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'customer_name' => 'أحمد',
            'rating' => 5,
            'comment' => 'ثبات ممتاز',
            'is_approved' => true,
        ]);

        $url = route('storefront.product', ['slug' => $product->slug]);

        $this->get($url)
            ->assertOk()
            ->assertSee('<link rel="canonical" href="'.$url.'">', false)
            ->assertSee('<meta property="og:type" content="product">', false)
            ->assertSee('<meta property="product:price:amount" content="350000.00">', false)
            ->assertSee('<meta property="product:availability" content="in stock">', false)
            ->assertSee('"@type":"Product"', false)
            ->assertSee('"@type":"AggregateRating"', false)
            ->assertSee('"@type":"BreadcrumbList"', false)
            ->assertSee('https://schema.org/InStock', false);
    }

    public function test_transactional_pages_are_marked_noindex(): void
    {
        $this->get('/cart')
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);

        $order = Order::factory()->create();

        $this->get(route('storefront.confirmation', ['orderNumber' => $order->order_number]))
            ->assertOk()
            ->assertSee('<meta name="robots" content="noindex, nofollow">', false);
    }
}
