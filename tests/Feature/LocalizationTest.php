<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Support\Locale;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class LocalizationTest extends TestCase
{
    use RefreshDatabase;

    public function test_the_storefront_is_arabic_and_rtl_by_default(): void
    {
        $this->get('/')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('lang="ar"', false)
            ->assertSee('سافيورا');
    }

    public function test_a_device_reporting_english_still_gets_arabic(): void
    {
        // Most devices in the target market report an English OS locale.
        $this->withHeader('Accept-Language', 'en-US,en;q=0.9')
            ->get('/')
            ->assertSee('dir="rtl"', false);
    }

    public function test_choosing_english_switches_the_whole_page_to_ltr(): void
    {
        $this->post(route('locale.switch'), ['locale' => 'en']);

        $this->get('/')
            ->assertSee('dir="ltr"', false)
            ->assertSee('lang="en"', false)
            ->assertSee('Saffiora');
    }

    public function test_an_unsupported_locale_is_ignored(): void
    {
        $this->post(route('locale.switch'), ['locale' => 'fr']);

        $this->get('/')->assertSee('dir="rtl"', false);
    }

    public function test_product_names_fall_back_to_arabic_when_english_is_missing(): void
    {
        $product = Product::factory()->create(['name_ar' => 'ملبس اللوز', 'name_en' => null]);

        app()->setLocale('en');
        $this->assertSame('ملبس اللوز', $product->fresh()->name);

        app()->setLocale('ar');
        $this->assertSame('ملبس اللوز', $product->fresh()->name);
    }

    public function test_direction_helpers_follow_the_active_locale(): void
    {
        app()->setLocale('ar');
        $this->assertTrue(Locale::isRtl());
        $this->assertSame('right', Locale::start());
        $this->assertSame('سافيورا', Locale::brand());

        app()->setLocale('en');
        $this->assertFalse(Locale::isRtl());
        $this->assertSame('left', Locale::start());
        $this->assertSame('Saffiora', Locale::brand());
    }

    public function test_every_arabic_translation_key_has_an_english_counterpart(): void
    {
        $flatten = function (array $values, string $prefix = '') use (&$flatten): array {
            $keys = [];

            foreach ($values as $key => $value) {
                $path = $prefix === '' ? $key : "{$prefix}.{$key}";
                $keys = array_merge($keys, is_array($value) ? $flatten($value, $path) : [$path]);
            }

            return $keys;
        };

        $arabic = $flatten(require lang_path('ar/naqsha.php'));
        $english = $flatten(require lang_path('en/naqsha.php'));

        $this->assertSame([], array_values(array_diff($arabic, $english)), 'Missing English keys');
        $this->assertSame([], array_values(array_diff($english, $arabic)), 'Missing Arabic keys');
    }
}
