<?php

namespace Tests\Feature;

use App\Filament\Resources\Users\Pages\EditUser;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Models\User;
use App\Support\LegalDetails;
use App\Support\Roles;
use Filament\Actions\DeleteAction;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use PHPUnit\Framework\Attributes\DataProvider;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class LegalPagesTest extends TestCase
{
    use RefreshDatabase;

    private const DETAILS = [
        'owner_ar' => 'شركة الاختبار',
        'owner_en' => 'Test Company LLC',
        'address_ar' => 'حلب',
        'address_en' => 'Aleppo',
        'contact_email' => 'privacy@example.test',
        'order_retention_years' => 5,
        'usage_retention_months' => 12,
        'reply_days' => 30,
        'minimum_age' => 13,
        'updated_on' => '2026-12-30',
    ];

    public function test_pages_stay_hidden_while_any_detail_is_missing(): void
    {
        foreach (array_keys(self::DETAILS) as $key) {
            config(['naqsha.legal' => [...self::DETAILS, $key => null]]);

            $this->assertSame([$key], LegalDetails::missing());
            $this->get('/privacy')->assertNotFound();
            $this->get('/delete-account')->assertNotFound();
        }

        $this->get('/')->assertDontSee('/delete-account');
        $this->get('/sitemap.xml')->assertDontSee('/privacy');
    }

    public function test_pages_are_public_behind_the_coming_soon_gate_once_complete(): void
    {
        config(['naqsha.legal' => self::DETAILS, 'naqsha.coming_soon' => true]);

        $this->get('/privacy')->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('شركة الاختبار')
            ->assertSee('5 سنوات')
            ->assertSee('12 شهراً')
            ->assertSee('30 يوماً');

        $this->get('/delete-account/en')->assertOk()
            ->assertSee('dir="ltr"', false)
            ->assertSee('Test Company LLC')
            ->assertSee('mailto:privacy@example.test?subject=Delete%20my%20account', false);

        $this->get('/')->assertSee(__('naqsha.coming_soon.headline'))->assertSee('/privacy');
        $this->get('/sitemap.xml')->assertSee('/privacy')->assertSee('/delete-account');
        $this->get('/privacy/fr')->assertNotFound();
    }

    #[DataProvider('pages')]
    public function test_no_blank_or_placeholder_is_left_on_a_complete_page(string $path): void
    {
        config(['naqsha.legal' => self::DETAILS]);

        $body = preg_replace('/^.*<body/s', '', $this->get($path)->assertOk()->getContent());
        $text = strip_tags($body);

        $this->assertStringNotContainsString('<mark', $body);
        $this->assertDoesNotMatchRegularExpression('/:[a-z_]{3,}|legal\.[a-z]/', $text);
    }

    /** @return array<string, array{string}> */
    public static function pages(): array
    {
        return [
            'privacy ar' => ['/privacy/ar'],
            'privacy en' => ['/privacy/en'],
            'deletion ar' => ['/delete-account/ar'],
            'deletion en' => ['/delete-account/en'],
        ];
    }

    public function test_both_languages_cover_the_same_points(): void
    {
        $shape = fn (string $page, string $locale): array => array_map(
            fn (array $section): array => array_map(fn ($part) => is_array($part) ? count($part) : null, $section),
            trans("legal.{$page}.sections", [], $locale),
        );

        foreach (['privacy', 'delete_account'] as $page) {
            $this->assertSame($shape($page, 'en'), $shape($page, 'ar'));
        }
    }

    public function test_deleting_a_customer_from_the_admin_panel_takes_their_name_off_reviews(): void
    {
        Role::findOrCreate(Roles::ADMIN);
        $admin = User::factory()->create(['is_active' => true]);
        $admin->assignRole(Roles::ADMIN);

        $customer = User::factory()->create();
        $order = Order::factory()->create(['user_id' => $customer->id]);
        $review = Review::create([
            'product_id' => Product::factory()->create()->id,
            'order_id' => $order->id,
            'user_id' => $customer->id,
            'customer_name' => $customer->name,
            'customer_email' => $customer->email,
            'rating' => 5,
        ]);

        $this->actingAs($admin);
        Livewire::test(EditUser::class, ['record' => $customer->getRouteKey()])
            ->callAction(DeleteAction::class);

        $this->assertModelMissing($customer);
        $this->assertDatabaseHas('reviews', ['id' => $review->id, 'customer_name' => '', 'customer_email' => null]);
        $this->assertDatabaseHas('orders', ['id' => $order->id, 'user_id' => null]);
    }
}
