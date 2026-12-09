<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ComingSoonTest extends TestCase
{
    use RefreshDatabase;

    public function test_local_and_testing_environments_access_the_full_storefront(): void
    {
        $this->assertFalse(config('naqsha.coming_soon'));

        $this->get('/')
            ->assertOk()
            ->assertSee(__('naqsha.store.hero_title'))
            ->assertDontSee(__('naqsha.coming_soon.headline'));
    }

    public function test_coming_soon_gate_shows_teaser_on_storefront_but_keeps_admin_and_health_open(): void
    {
        config(['naqsha.coming_soon' => true]);

        $this->get('/')
            ->assertOk()
            ->assertSee(__('naqsha.coming_soon.headline'))
            ->assertSee('images/brand/logo_v_white.svg')
            ->assertDontSee(__('naqsha.store.hero_title'));

        $this->get('/admin/login')
            ->assertOk()
            ->assertDontSee(__('naqsha.coming_soon.headline'));

        $this->get('/up')->assertOk();
        $this->get('/sitemap.xml')->assertOk();
    }

    public function test_coming_soon_preview_route_works_locally(): void
    {
        $this->assertFalse(config('naqsha.coming_soon'));

        $this->get('/coming-soon')
            ->assertOk()
            ->assertSee(__('naqsha.coming_soon.headline'));
    }
}
