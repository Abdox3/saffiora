<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Models\User;
use App\Support\Roles;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\File;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use Spatie\Permission\Models\Role;
use Tests\TestCase;

class CaptureStudioTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();

        foreach (Roles::ALL as $role) {
            Role::findOrCreate($role, 'web');
        }
    }

    protected function staff(string $role = Roles::ADMIN): User
    {
        return User::factory()->create(['is_active' => true])->syncRoles([$role]);
    }

    /** A square JPEG the size the studio actually uploads, as an UploadedFile. */
    protected function shot(int $index, int $size = 900): UploadedFile
    {
        $angle = $index / 8 * 2 * M_PI;

        $image = new Imagick;
        $image->newImage($size, $size, new ImagickPixel('white'));

        $draw = new ImagickDraw;
        $draw->setFillColor(new ImagickPixel('#6b3f24'));
        $draw->ellipse($size / 2, $size / 2, 140 + 25 * cos($angle), 200, 0, 360);
        $image->drawImage($draw);

        $image->setImageFormat('jpeg');

        $path = storage_path('framework/testing/shot-'.bin2hex(random_bytes(4)).'.jpg');
        File::ensureDirectoryExists(dirname($path));
        $image->writeImage($path);
        $image->clear();

        return new UploadedFile($path, "frame-{$index}.jpg", 'image/jpeg', null, true);
    }

    /** Walks the studio's upload sequence: one request per frame, then finalize. */
    protected function shoot(Product $product, int $frames, string $mode = 'spin', array $finalize = [])
    {
        $session = 'test-'.bin2hex(random_bytes(6));

        for ($i = 0; $i < $frames; $i++) {
            $this->postJson(
                route('filament.admin.media.capture.frame', ['product' => $product]),
                ['session' => $session, 'index' => $i, 'frame' => $this->shot($i)],
            )->assertOk();
        }

        return $this->postJson(
            route('filament.admin.media.capture.finalize', ['product' => $product]),
            array_merge(['session' => $session, 'mode' => $mode], $finalize),
        );
    }

    public function test_a_shoot_becomes_an_ordered_spin_with_a_looping_preview(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $response = $this->shoot($product, 6)->assertOk();

        $this->assertSame(6, $response->json('stored'));
        $this->assertNotNull($response->json('preview_url'));

        $product->refresh();

        $this->assertSame(6, $product->spinFrameCount());
        $this->assertSame(
            range(0, 5),
            $product->getMedia('frames_360')->map(fn ($m) => $m->getCustomProperty('frame_index'))->all(),
        );
        $this->assertSame(6, (new Imagick($product->getFirstMedia('spin_preview')->getPath()))->getNumberImages());
    }

    public function test_frames_are_assembled_in_shot_order_not_arrival_order(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $session = 'test-'.bin2hex(random_bytes(6));

        // A flaky connection can land frames out of order; the index decides the sequence.
        foreach ([3, 0, 2, 1] as $index) {
            $this->postJson(
                route('filament.admin.media.capture.frame', ['product' => $product]),
                ['session' => $session, 'index' => $index, 'frame' => $this->shot($index)],
            )->assertOk();
        }

        $this->postJson(
            route('filament.admin.media.capture.finalize', ['product' => $product]),
            ['session' => $session, 'mode' => 'spin'],
        )->assertOk();

        $this->assertSame(
            range(0, 3),
            $product->refresh()->getMedia('frames_360')
                ->map(fn ($m) => $m->getCustomProperty('frame_index'))->all(),
        );
    }

    public function test_gallery_mode_adds_photos_without_touching_the_spin(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $this->shoot($product, 4)->assertOk();
        $this->shoot($product, 2, mode: 'gallery')->assertOk();

        $product->refresh();

        $this->assertSame(2, $product->getMedia('gallery')->count());
        $this->assertSame(4, $product->spinFrameCount());
    }

    public function test_a_second_shoot_replaces_the_first(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $this->shoot($product, 6)->assertOk();
        $this->shoot($product, 3)->assertOk();

        $this->assertSame(3, $product->refresh()->spinFrameCount());
    }

    public function test_a_spin_needs_more_than_one_shot(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $this->shoot($product, 1)->assertStatus(422);

        $this->assertSame(0, $product->refresh()->spinFrameCount());
    }

    public function test_finalizing_an_empty_session_is_rejected(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $this->postJson(
            route('filament.admin.media.capture.finalize', ['product' => $product]),
            ['session' => 'test-'.str_repeat('a', 10), 'mode' => 'spin'],
        )->assertStatus(422);
    }

    public function test_the_staging_directory_is_cleaned_up_afterwards(): void
    {
        $user = $this->staff();
        $this->actingAs($user);
        $product = Product::factory()->can(4)->create();

        $this->shoot($product, 3)->assertOk();

        $this->assertEmpty(File::directories(storage_path("app/capture/{$user->id}/{$product->id}")));
    }

    public function test_a_packer_cannot_capture_product_photos(): void
    {
        $this->actingAs($this->staff(Roles::PACKER));
        $product = Product::factory()->can(4)->create();

        $this->postJson(
            route('filament.admin.media.capture.frame', ['product' => $product]),
            ['session' => 'test-'.str_repeat('b', 10), 'index' => 0, 'frame' => $this->shot(0)],
        )->assertForbidden();
    }

    public function test_a_session_name_that_could_escape_the_staging_directory_is_rejected(): void
    {
        $this->actingAs($this->staff());
        $product = Product::factory()->can(4)->create();

        $this->postJson(
            route('filament.admin.media.capture.frame', ['product' => $product]),
            ['session' => '../../../etc', 'index' => 0, 'frame' => $this->shot(0)],
        )->assertStatus(422);
    }

    public function test_the_studio_page_loads_for_staff(): void
    {
        $product = Product::factory()->can(4)->create(['name_ar' => 'علبة للتصوير']);

        $this->actingAs($this->staff())
            ->get("/admin/products/{$product->id}/capture")
            ->assertOk()
            ->assertSee('استوديو التصوير')
            ->assertSee('علبة للتصوير');
    }

    public function test_a_packer_cannot_open_the_studio_page(): void
    {
        $product = Product::factory()->can(4)->create();

        $this->actingAs($this->staff(Roles::PACKER))
            ->get("/admin/products/{$product->id}/capture")
            ->assertForbidden();
    }

    public function test_the_printable_dial_has_one_mark_per_frame(): void
    {
        $product = Product::factory()->can(4)->create();

        $response = $this->actingAs($this->staff())
            ->get(route('filament.admin.media.turntable-guide', ['product' => $product, 'frames' => 12]))
            ->assertOk();

        // One numbered mark per shot, so the dial and the shoot cannot drift apart.
        $this->assertSame(12, substr_count($response->getContent(), '<line '));
        $this->assertStringContainsString('>12</text>', $response->getContent());
    }

    public function test_an_unsupported_frame_count_falls_back_to_the_default(): void
    {
        $product = Product::factory()->can(4)->create();

        $response = $this->actingAs($this->staff())
            ->get(route('filament.admin.media.turntable-guide', ['product' => $product, 'frames' => 999]))
            ->assertOk();

        $this->assertSame(24, substr_count($response->getContent(), '<line '));
    }
}
