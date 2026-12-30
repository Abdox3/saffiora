<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Enums\SelectionSource;
use App\Filament\Pages\StoreSettings;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Users\UserResource;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Models\User;
use App\Services\Orders\CartLine;
use App\Services\Orders\OrderPlacementService;
use App\Support\Roles;
use App\Support\ShamCash;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class AdminPanelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Roles::ALL as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    protected function staff(string $role): User
    {
        return User::factory()->create(['is_active' => true])->syncRoles([$role]);
    }

    public function test_the_panel_is_in_arabic_and_rtl(): void
    {
        $this->actingAs($this->staff(Roles::ADMIN))
            ->get('/admin')
            ->assertOk()
            ->assertSee('dir="rtl"', false)
            ->assertSee('سافيورا');
    }

    public function test_admins_can_toggle_sham_cash_on_and_off_from_store_settings(): void
    {
        $this->actingAs($this->staff(Roles::ADMIN))
            ->get('/admin/store-settings')
            ->assertOk();

        // Disabled by default, even if a fallback account is configured.
        config(['naqsha.checkout.sham_cash_account' => '0933 000 000']);
        $this->assertFalse(ShamCash::isEnabled());
        $this->assertNotContains(PaymentMethod::ShamCash, PaymentMethod::available());

        config(['naqsha.checkout.sham_cash_account' => null]);

        // Enabling without an account or QR code fails validation.
        Livewire::test(StoreSettings::class)
            ->set('data.sham_cash_enabled', true)
            ->set('data.sham_cash_account', '')
            ->call('save')
            ->assertHasErrors(['data.sham_cash_account']);

        // Enabling with an account makes Sham Cash available at checkout and bootstrap.
        Livewire::test(StoreSettings::class)
            ->set('data.sham_cash_enabled', true)
            ->set('data.sham_cash_account', '0933 111 222')
            ->set('data.sham_cash_account_name', 'Saffiora')
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(ShamCash::isEnabled());
        $this->assertSame('0933 111 222', ShamCash::account());
        $this->assertSame('Saffiora', ShamCash::accountName());
        $this->assertContains(PaymentMethod::ShamCash, PaymentMethod::available());
        $this->getJson('/api/v1/bootstrap')
            ->assertJsonPath('sham_cash_enabled', true)
            ->assertJsonPath('sham_cash_account', '0933 111 222');

        // Toggling off disables Sham Cash while preserving the saved account for later re-enabling.
        Livewire::test(StoreSettings::class)
            ->set('data.sham_cash_enabled', false)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertFalse(ShamCash::isEnabled());
        $this->assertSame('0933 111 222', ShamCash::account());
        $this->assertNotContains(PaymentMethod::ShamCash, PaymentMethod::available());
        $this->getJson('/api/v1/bootstrap')
            ->assertJsonPath('sham_cash_enabled', false)
            ->assertJsonPath('sham_cash_account', null);

        // Toggling back on restores Sham Cash immediately.
        Livewire::test(StoreSettings::class)
            ->set('data.sham_cash_enabled', true)
            ->call('save')
            ->assertHasNoErrors();

        $this->assertTrue(ShamCash::isEnabled());
        $this->assertContains(PaymentMethod::ShamCash, PaymentMethod::available());
    }

    public function test_a_deactivated_account_cannot_reach_the_panel(): void
    {
        $user = $this->staff(Roles::ADMIN);
        $user->update(['is_active' => false]);

        $this->actingAs($user)->get('/admin')->assertForbidden();
    }

    public function test_customers_cannot_reach_the_panel(): void
    {
        $customer = User::factory()->create(['is_active' => true]);

        foreach (['/admin', '/admin/orders', '/admin/inventory-items', '/admin/delivery-zones'] as $page) {
            $this->actingAs($customer)->get($page)->assertForbidden();
        }
    }

    public function test_every_panel_role_still_reaches_the_panel(): void
    {
        foreach ([Roles::ADMIN, Roles::ORDER_MANAGER, Roles::PACKER] as $role) {
            $this->actingAs($this->staff($role))->get('/admin/orders')->assertOk();
        }
    }

    public function test_only_admins_manage_staff_accounts(): void
    {
        $this->actingAs($this->staff(Roles::ADMIN));
        $this->assertTrue(UserResource::canAccess());

        $this->actingAs($this->staff(Roles::ORDER_MANAGER));
        $this->assertFalse(UserResource::canAccess());

        $this->actingAs($this->staff(Roles::PACKER));
        $this->assertFalse(UserResource::canAccess());
    }

    public function test_packers_do_not_get_the_catalogue(): void
    {
        $this->actingAs($this->staff(Roles::PACKER));
        $this->assertFalse(ProductResource::canAccess());

        $this->actingAs($this->staff(Roles::ORDER_MANAGER));
        $this->assertTrue(ProductResource::canAccess());
    }

    public function test_the_orders_list_loads_for_staff(): void
    {
        $can = Product::factory()->can(3)->withStock(20)->create();
        $items = Product::factory()->count(2)->withStock(40)->create();

        app(OrderPlacementService::class)->place(collect([
            new CartLine(
                id: 'l1',
                can: $can,
                quantity: 1,
                items: $items->map(fn (Product $p) => ['product' => $p, 'quantity' => 1]),
                source: SelectionSource::Custom,
            ),
        ]), [
            'customer_name' => 'سامر',
            'customer_phone' => '0912345678',
            'delivery_zone_id' => DeliveryZone::factory()->create()->id,
            'address_line' => 'حلب',
            'payment_method' => 'sham_cash',
            'payment_reference' => 'SC-1',
        ]);

        $this->actingAs($this->staff(Roles::ORDER_MANAGER))
            ->get('/admin/orders')
            ->assertOk()
            ->assertSee('سامر');
    }

    public function test_the_analytics_page_is_restricted_to_managers_and_admins(): void
    {
        $this->actingAs($this->staff(Roles::ADMIN))
            ->get('/admin/analytics')
            ->assertOk()
            ->assertSee('لوحة التحليلات');

        $this->actingAs($this->staff(Roles::PACKER))
            ->get('/admin/analytics')
            ->assertForbidden();
    }

    public function test_the_catalogue_pages_load_including_the_media_columns(): void
    {
        Product::factory()->can(4)->withStock(5)->create(['name_ar' => 'علبة اختبار']);

        $this->actingAs($this->staff(Roles::ADMIN))
            ->get('/admin/products')
            ->assertOk()
            ->assertSee('علبة اختبار');

        $this->actingAs($this->staff(Roles::ADMIN))
            ->get('/admin/products/create')
            ->assertOk();
    }

    public function test_a_can_edit_page_exposes_its_recommendation_sets(): void
    {
        $can = Product::factory()->can(4)->withStock(5)->create();

        $this->actingAs($this->staff(Roles::ADMIN))
            ->get("/admin/products/{$can->id}/edit")
            ->assertOk()
            ->assertSee('المجموعات المقترحة');
    }

    public function test_the_inventory_list_loads(): void
    {
        Product::factory()->withStock(5)->create(['name_ar' => 'صنف مخزون']);

        $this->actingAs($this->staff(Roles::ADMIN))
            ->get('/admin/inventory-items')
            ->assertOk()
            ->assertSee('صنف مخزون');
    }
}
