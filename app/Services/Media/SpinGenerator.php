<?php

namespace App\Services\Media;

use App\Models\Product;
use Illuminate\Support\Facades\File;
use Imagick;
use RuntimeException;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

/**
 * Turns a sequence of stills into a 360° spin.
 *
 * Two things make a hand-shot spin look shot on a rig rather than on a kitchen table:
 * every frame is cropped to the *same* box so the product does not wobble as it turns,
 * and the whole sequence is also published as one looping animation that can be put on a
 * card or sent to a customer without a viewer.
 */
class SpinGenerator
{
    public const COLLECTION_FRAMES = 'frames_360';

    public const COLLECTION_PREVIEW = 'spin_preview';

    /** Frame counts that divide a full turn evenly and stay shootable by hand. */
    public const FRAME_COUNT_OPTIONS = [12, 16, 24, 36];

    public const FRAME_SIZE = 1200;

    public const PREVIEW_SIZE = 640;

    /** A full turn in roughly four seconds, regardless of how many frames there are. */
    public const SPIN_DURATION_MS = 4000;

    /**
     * Replace a product's spin with these frames, in the order given.
     *
     * @param  array<int, string>  $paths  absolute paths to the captured stills, in turn order
     * @return int the number of frames stored
     */
    public function replaceFrames(Product $product, array $paths, bool $autoTrim = true): int
    {
        if (count($paths) < 2) {
            throw new RuntimeException('A spin needs at least two frames.');
        }

        $workingDir = $this->workingDirectory();

        try {
            $normalized = $this->normalize($paths, $workingDir, $autoTrim);

            $product->clearMediaCollection(self::COLLECTION_FRAMES);

            foreach ($normalized as $index => $path) {
                $product
                    ->addMedia($path)
                    ->preservingOriginal()
                    ->usingFileName(sprintf('spin-%03d.jpg', $index + 1))
                    ->withCustomProperties(['frame_index' => $index])
                    ->toMediaCollection(self::COLLECTION_FRAMES);
            }

            $product->refresh();
            $this->generatePreview($product);

            return count($normalized);
        } finally {
            File::deleteDirectory($workingDir);
        }
    }

    /** Re-derive the looping animation from whatever frames the product already has. */
    public function generatePreview(Product $product): ?Media
    {
        $frames = $product->getMedia(self::COLLECTION_FRAMES);

        if ($frames->count() < 2) {
            $product->clearMediaCollection(self::COLLECTION_PREVIEW);

            return null;
        }

        $workingDir = $this->workingDirectory();

        try {
            $animation = new Imagick;
            $delay = (int) round(self::SPIN_DURATION_MS / $frames->count() / 10); // centiseconds

            foreach ($frames as $frame) {
                $image = new Imagick($frame->getPath());
                $image->setImageBackgroundColor('white');
                $image = $image->flattenImages();
                if ($image->getImageWidth() > self::PREVIEW_SIZE) {
                    $image->thumbnailImage(self::PREVIEW_SIZE, self::PREVIEW_SIZE, true);
                }

                $image->setImageDelay(max(2, $delay));
                $animation->addImage($image);
            }

            $animation->setImageIterations(0); // loop forever

            [$path, $mime] = $this->encodeAnimation($animation, $workingDir);

            $product->clearMediaCollection(self::COLLECTION_PREVIEW);

            return $product
                ->addMedia($path)
                ->preservingOriginal()
                ->usingFileName('spin.'.pathinfo($path, PATHINFO_EXTENSION))
                ->withCustomProperties(['frames' => $frames->count(), 'mime' => $mime])
                ->toMediaCollection(self::COLLECTION_PREVIEW);
        } finally {
            File::deleteDirectory($workingDir);
        }
    }

    /**
     * Square, deskew-free, identically framed stills.
     *
     * @param  array<int, string>  $paths
     * @return array<int, string>
     */
    protected function normalize(array $paths, string $workingDir, bool $autoTrim): array
    {
        $images = [];

        foreach ($paths as $path) {
            $image = new Imagick($path);
            $image->autoOrient(); // phones record rotation in EXIF rather than in pixels
            $image->setImageBackgroundColor('white');
            $image = $image->flattenImages();
            $images[] = $image;
        }

        $crop = $autoTrim ? $this->sharedCropBox($images) : null;
        $output = [];

        foreach ($images as $index => $image) {
            if ($crop !== null) {
                $image->cropImage($crop['width'], $crop['height'], $crop['x'], $crop['y']);
                $image->setImagePage(0, 0, 0, 0);
            } else {
                $this->centerSquare($image);
            }

            // Only ever scale down. A tight crop upscaled back to FRAME_SIZE would cost
            // bytes on a slow connection to show detail that was never captured.
            if ($image->getImageWidth() > self::FRAME_SIZE) {
                $image->thumbnailImage(self::FRAME_SIZE, self::FRAME_SIZE, true);
            }

            $image->setImageFormat('jpeg');
            $image->setImageCompressionQuality(88);
            $image->stripImage();

            $target = $workingDir.'/'.sprintf('frame-%03d.jpg', $index);
            $image->writeImage($target);
            $image->clear();

            $output[] = $target;
        }

        return $output;
    }

    /**
     * One crop box that contains the product in *every* frame.
     *
     * Each frame is trimmed against its own background colour to find where the product
     * sits; the union of those boxes, padded and squared off, becomes the single window
     * used for all of them.
     *
     * Cropping each frame to its own trim would be a mistake: the product's silhouette
     * changes as it turns, so per-frame framing makes it slide and pulse in size. A shared
     * window keeps scale and position honest — what moves on screen is the product actually
     * turning, not the crop chasing it.
     *
     * @param  array<int, Imagick>  $images
     * @return array{x: int, y: int, width: int, height: int}|null
     */
    protected function sharedCropBox(array $images): ?array
    {
        $canvasWidth = $images[0]->getImageWidth();
        $canvasHeight = $images[0]->getImageHeight();

        $left = $canvasWidth;
        $top = $canvasHeight;
        $right = 0;
        $bottom = 0;

        foreach ($images as $image) {
            if ($image->getImageWidth() !== $canvasWidth || $image->getImageHeight() !== $canvasHeight) {
                // Frames shot at mixed sizes cannot share a pixel box.
                return null;
            }

            $probe = clone $image;
            $probe->trimImage(0.12 * $probe->getQuantumRange()['quantumRangeLong']);

            // getImagePage() reports the original canvas plus the offset the trim landed at;
            // the size of what survived comes from the trimmed image itself.
            $page = $probe->getImagePage();
            $trimmedWidth = $probe->getImageWidth();
            $trimmedHeight = $probe->getImageHeight();
            $probe->clear();

            if ($trimmedWidth === 0 || $trimmedHeight === 0) {
                return null; // a blank frame: trust nothing
            }

            $left = min($left, $page['x']);
            $top = min($top, $page['y']);
            $right = max($right, $page['x'] + $trimmedWidth);
            $bottom = max($bottom, $page['y'] + $trimmedHeight);
        }

        $width = $right - $left;
        $height = $bottom - $top;
        $coverage = ($width * $height) / ($canvasWidth * $canvasHeight);

        // Too small means the trim latched onto a shadow; too large means the background was
        // never plain enough to trim. Either way, leave the framing alone.
        if ($coverage < 0.05 || $coverage > 0.97) {
            return null;
        }

        // Breathing room so the product is not welded to the edge of the frame.
        $padding = (int) round(max($width, $height) * 0.09);
        $left -= $padding;
        $top -= $padding;
        $width += $padding * 2;
        $height += $padding * 2;

        $side = min(max($width, $height), $canvasWidth, $canvasHeight);
        $centerX = $left + intdiv($width, 2);
        $centerY = $top + intdiv($height, 2);

        return [
            'width' => $side,
            'height' => $side,
            'x' => max(0, min($centerX - intdiv($side, 2), $canvasWidth - $side)),
            'y' => max(0, min($centerY - intdiv($side, 2), $canvasHeight - $side)),
        ];
    }

    protected function centerSquare(Imagick $image): void
    {
        $side = min($image->getImageWidth(), $image->getImageHeight());

        $image->cropImage(
            $side,
            $side,
            intdiv($image->getImageWidth() - $side, 2),
            intdiv($image->getImageHeight() - $side, 2),
        );

        $image->setImagePage(0, 0, 0, 0);
    }

    /**
     * Animated WebP where the host's ImageMagick can write it, GIF otherwise. GIF is much
     * heavier but universally supported, so a deployment never silently loses the preview.
     *
     * @return array{0: string, 1: string} path and mime type
     */
    protected function encodeAnimation(Imagick $animation, string $workingDir): array
    {
        if (in_array('WEBP', Imagick::queryFormats(), true)) {
            try {
                $path = $workingDir.'/spin.webp';
                $webp = $animation->coalesceImages();
                $webp->setImageFormat('webp');
                $webp->setOption('webp:method', '4');
                $webp->setOption('webp:lossless', 'false');
                $webp->writeImages($path, true);

                if (File::exists($path) && File::size($path) > 0) {
                    return [$path, 'image/webp'];
                }
            } catch (\Throwable) {
                // fall through to GIF
            }
        }

        $path = $workingDir.'/spin.gif';
        $gif = $animation->coalesceImages();
        $gif->setImageFormat('gif');
        $gif->writeImages($path, true);

        return [$path, 'image/gif'];
    }

    protected function workingDirectory(): string
    {
        $dir = storage_path('app/spin-'.bin2hex(random_bytes(6)));
        File::ensureDirectoryExists($dir);

        return $dir;
    }
}
