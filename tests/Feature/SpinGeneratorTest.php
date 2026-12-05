<?php

namespace Tests\Feature;

use App\Models\Product;
use App\Services\Media\SpinGenerator;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\File;
use Imagick;
use ImagickDraw;
use ImagickPixel;
use RuntimeException;
use Tests\TestCase;

class SpinGeneratorTest extends TestCase
{
    use RefreshDatabase;

    protected string $frameDir;

    protected function setUp(): void
    {
        parent::setUp();

        $this->frameDir = storage_path('framework/testing/spin-'.bin2hex(random_bytes(4)));
        File::ensureDirectoryExists($this->frameDir);
    }

    protected function tearDown(): void
    {
        File::deleteDirectory($this->frameDir);

        parent::tearDown();
    }

    /**
     * Stand-in for a turntable shoot: a shape on a plain background that drifts a little
     * between frames, the way a hand-turned product does.
     *
     * @return array<int, string>
     */
    protected function shootFrames(
        int $count = 8,
        int $width = 1200,
        int $height = 900,
        int $drift = 20,
        string $background = 'white',
    ): array {
        $paths = [];

        for ($i = 0; $i < $count; $i++) {
            $angle = $i / $count * 2 * M_PI;

            $image = new Imagick;
            $image->newImage($width, $height, new ImagickPixel($background));

            $draw = new ImagickDraw;
            $draw->setFillColor(new ImagickPixel('#6b3f24'));
            $draw->ellipse(
                $width / 2 + cos($angle) * $drift,
                $height / 2 + sin($angle) * ($drift / 2),
                120 + 20 * cos($angle),
                180,
                0,
                360,
            );
            $image->drawImage($draw);

            $image->setImageFormat('jpeg');
            $path = $this->frameDir.'/'.sprintf('shot-%02d.jpg', $i);
            $image->writeImage($path);
            $image->clear();

            $paths[] = $path;
        }

        return $paths;
    }

    public function test_it_stores_the_frames_in_the_order_they_were_shot(): void
    {
        $product = Product::factory()->can(4)->create();

        $stored = app(SpinGenerator::class)->replaceFrames($product, $this->shootFrames(8));

        $this->assertSame(8, $stored);

        $frames = $product->refresh()->getMedia('frames_360');

        $this->assertCount(8, $frames);
        $this->assertSame(
            range(0, 7),
            $frames->map(fn ($media) => $media->getCustomProperty('frame_index'))->all(),
        );
        $this->assertSame(8, $product->spinFrameCount());
    }

    public function test_every_frame_comes_out_the_same_square_size(): void
    {
        $product = Product::factory()->can(4)->create();

        app(SpinGenerator::class)->replaceFrames($product, $this->shootFrames(6));

        $sizes = $product->refresh()->getMedia('frames_360')
            ->map(fn ($media) => array_slice(getimagesize($media->getPath()), 0, 2))
            ->unique(fn ($size) => implode('x', $size));

        // A spin only reads as a spin if every frame shares one window onto the product.
        $this->assertCount(1, $sizes);
        $this->assertSame($sizes->first()[0], $sizes->first()[1]);
        $this->assertLessThanOrEqual(SpinGenerator::FRAME_SIZE, $sizes->first()[0]);
    }

    public function test_it_crops_a_plain_background_down_to_the_product(): void
    {
        $product = Product::factory()->can(4)->create();

        // The shape occupies a small part of a wide frame; trimming should close in on it.
        app(SpinGenerator::class)->replaceFrames($product, $this->shootFrames(6, 1600, 1200));

        $trimmed = getimagesize($product->refresh()->getMedia('frames_360')->first()->getPath());

        // Closed in on the product rather than keeping the whole wide frame, and never
        // enlarged past what the camera actually captured.
        $this->assertLessThan(900, $trimmed[0]);
        $this->assertGreaterThan(200, $trimmed[0]);
    }

    public function test_it_leaves_framing_alone_when_the_background_is_not_plain(): void
    {
        $product = Product::factory()->can(4)->create();

        $paths = [];

        foreach ($this->shootFrames(4, 1000, 1000) as $index => $path) {
            // Noise across the whole frame: nothing sensible to trim against.
            $image = new Imagick($path);
            $draw = new ImagickDraw;

            for ($i = 0; $i < 400; $i++) {
                $draw->setFillColor(new ImagickPixel(sprintf('rgb(%d,%d,%d)', random_int(0, 255), random_int(0, 255), random_int(0, 255))));
                $draw->rectangle(random_int(0, 990), random_int(0, 990), random_int(0, 990), random_int(0, 990));
            }

            $image->drawImage($draw);
            $image->writeImage($path);
            $image->clear();

            $paths[$index] = $path;
        }

        app(SpinGenerator::class)->replaceFrames($product, $paths);

        // Still square and uniform — it just falls back to a centre crop.
        $size = getimagesize($product->refresh()->getMedia('frames_360')->first()->getPath());
        $this->assertSame($size[0], $size[1]);
    }

    public function test_it_publishes_one_looping_animation_of_the_whole_turn(): void
    {
        $product = Product::factory()->can(4)->create();

        app(SpinGenerator::class)->replaceFrames($product, $this->shootFrames(8));

        $preview = $product->refresh()->getFirstMedia('spin_preview');

        $this->assertNotNull($preview);
        $this->assertContains($preview->mime_type, ['image/webp', 'image/gif']);
        $this->assertSame(8, $preview->getCustomProperty('frames'));

        $animation = new Imagick($preview->getPath());

        $this->assertSame(8, $animation->getNumberImages());
        $this->assertNotNull($product->spinPreviewUrl());
    }

    public function test_reshooting_replaces_the_previous_spin_rather_than_appending(): void
    {
        $product = Product::factory()->can(4)->create();
        $generator = app(SpinGenerator::class);

        $generator->replaceFrames($product, $this->shootFrames(8));
        $generator->replaceFrames($product->refresh(), $this->shootFrames(4));

        $product->refresh();

        $this->assertSame(4, $product->spinFrameCount());
        $this->assertSame(4, $product->getFirstMedia('spin_preview')->getCustomProperty('frames'));
    }

    public function test_the_preview_can_be_rebuilt_from_frames_uploaded_by_hand(): void
    {
        $product = Product::factory()->can(4)->create();

        foreach ($this->shootFrames(5) as $path) {
            $product->addMedia($path)->preservingOriginal()->toMediaCollection('frames_360');
        }

        app(SpinGenerator::class)->generatePreview($product->refresh());

        $this->assertSame(5, $product->refresh()->getFirstMedia('spin_preview')->getCustomProperty('frames'));
    }

    public function test_a_single_photo_is_refused_because_it_is_not_a_spin(): void
    {
        $product = Product::factory()->can(4)->create();

        $this->expectException(RuntimeException::class);

        app(SpinGenerator::class)->replaceFrames($product, $this->shootFrames(1));
    }

    public function test_the_api_publishes_both_the_frames_and_the_looping_preview(): void
    {
        $product = Product::factory()->can(4)->withStock(5)->create();

        app(SpinGenerator::class)->replaceFrames($product, $this->shootFrames(6));

        $response = $this->getJson('/api/v1/cans')->assertOk();

        $this->assertCount(6, $response->json('data.0.frames_360'));
        $this->assertStringContainsString('spin.', $response->json('data.0.spin_preview'));
    }

    public function test_a_product_without_a_spin_reports_a_null_preview(): void
    {
        Product::factory()->can(4)->withStock(5)->create();

        $response = $this->getJson('/api/v1/cans')->assertOk();

        $this->assertSame([], $response->json('data.0.frames_360'));
        $this->assertNull($response->json('data.0.spin_preview'));
    }

    public function test_clearing_the_frames_clears_the_preview(): void
    {
        $product = Product::factory()->can(4)->create();
        $generator = app(SpinGenerator::class);

        $generator->replaceFrames($product, $this->shootFrames(4));
        $product->refresh()->clearMediaCollection('frames_360');
        $generator->generatePreview($product->refresh());

        $this->assertNull($product->refresh()->getFirstMedia('spin_preview'));
    }
}
