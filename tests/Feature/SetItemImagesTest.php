<?php

namespace Tests\Feature;

use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\RelationManagers\RecommendationSetsRelationManager;
use App\Livewire\Storefront\CanFiller;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Models\User;
use App\Services\Orders\Cart;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use Livewire\Livewire;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class SetItemImagesTest extends TestCase
{
    use RefreshDatabase;

    protected function photograph(Product $product, string $colour = '#c67f35'): Product
    {
        $image = new Imagick;
        $image->newImage(400, 400, new ImagickPixel('#f6efe6'));

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel($colour));
        $draw->circle(200, 200, 200, 60);
        $image->drawImage($draw);
        $image->setImageFormat('jpeg');

        $path = storage_path('framework/testing/photo-'.bin2hex(random_bytes(4)).'.jpg');
        File::ensureDirectoryExists(dirname($path));
        $image->writeImage($path);
        $image->clear();

        $product->addMedia($path)->toMediaCollection('gallery');

        return $product->refresh();
    }

    protected function canWithSet(int $itemCount = 3, bool $photographed = false): array
    {
        $can = Product::factory()->can(4)->withStock(20)->create();
        $items = Product::factory()->count($itemCount)->withStock(40)->create();

        if ($photographed) {
            $items = $items->map(fn (Product $item) => $this->photograph($item));
        }

        $set = RecommendationSet::factory()->withItems($items)->create([
            'can_product_id' => $can->id,
        ]);

        return [$can, $items, $set->refresh()];
    }

    public function test_a_set_knows_whether_any_of_its_items_is_photographed(): void
    {
        [, , $bare] = $this->canWithSet(photographed: false);
        $this->assertFalse($bare->hasItemImages());

        [, , $shot] = $this->canWithSet(photographed: true);
        $this->assertTrue($shot->hasItemImages());
    }

    public function test_one_photographed_item_is_enough_to_show_the_picture_grid(): void
    {
        $can = Product::factory()->can(4)->withStock(20)->create();
        $items = Product::factory()->count(3)->withStock(40)->create();

        $this->photograph($items->first());

        $set = RecommendationSet::factory()->withItems($items)->create(['can_product_id' => $can->id]);

        // The rest fall back to placeholders in the same grid, which still reads correctly.
        $this->assertTrue($set->refresh()->hasItemImages());
    }

    public function test_the_builder_shows_each_item_photo_in_the_set_card(): void
    {
        [$can, $items] = $this->canWithSet(photographed: true);

        $component = Livewire::test(CanFiller::class, [
            'line' => app(Cart::class)->addCan($can, 1),
        ]);

        foreach ($items as $item) {
            $url = $item->getFirstMedia('gallery')->getUrl('thumb');

            $component->assertSee($url, escape: false);
            // The name stays alongside the picture rather than being replaced by it.
            $component->assertSee($item->name_ar);
        }
    }

    public function test_an_unphotographed_set_falls_back_to_names(): void
    {
        [$can, $items] = $this->canWithSet(photographed: false);

        $component = Livewire::test(CanFiller::class, [
            'line' => app(Cart::class)->addCan($can, 1),
        ]);

        foreach ($items as $item) {
            $component->assertSee($item->name_ar);
        }

        // No picture grid, so no thumbnails to render.
        $component->assertDontSee('conversions/');
    }

    public function test_a_repeated_item_is_labelled_with_its_quantity(): void
    {
        $can = Product::factory()->can(4)->withStock(20)->create();
        $item = $this->photograph(Product::factory()->minOrder(2)->withStock(40)->create());

        $set = RecommendationSet::factory()->withItems(collect([$item]))->create([
            'can_product_id' => $can->id,
        ]);

        $this->assertSame(2, $set->refresh()->items->first()->quantity);

        Livewire::test(CanFiller::class, [
            'line' => app(Cart::class)->addCan($can, 1),
        ])->assertSee('×2');
    }

    public function test_the_api_hands_the_app_an_image_for_every_set_item(): void
    {
        [$can, $items] = $this->canWithSet(photographed: true);

        $response = $this->getJson("/api/v1/cans/{$can->slug}")->assertOk();

        $setItems = $response->json('recommendation_sets.0.items');

        $this->assertCount($items->count(), $setItems);

        foreach ($setItems as $item) {
            $this->assertNotEmpty($item['product']['images'], 'A set item reached the app without a picture.');
            $this->assertArrayHasKey('thumb', $item['product']['images'][0]);
        }
    }

    public function test_the_admin_set_list_shows_item_thumbnails(): void
    {
        foreach (Roles::ALL as $role) {
            Role::findOrCreate($role, 'web');
        }

        [$can, $items] = $this->canWithSet(photographed: true);

        $this->actingAs(User::factory()->create(['is_active' => true])->syncRoles([Roles::ADMIN]));

        // The relation manager renders in its own Livewire request, so it is exercised
        // directly rather than through the edit page's initial HTML.
        Livewire::test(RecommendationSetsRelationManager::class, [
            'ownerRecord' => $can,
            'pageClass' => EditProduct::class,
        ])->assertSee($items->first()->getFirstMedia('gallery')->getUrl('thumb'), escape: false);
    }
}
