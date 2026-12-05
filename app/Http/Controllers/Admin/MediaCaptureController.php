<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Models\Product;
use App\Services\Media\SpinGenerator;
use App\Support\Roles;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\File;
use Illuminate\Validation\Rule;
use Symfony\Component\HttpKernel\Exception\HttpException;
use Throwable;

/**
 * Receives a shoot from the capture studio, one frame per request.
 *
 * Frames are uploaded individually rather than as one batch for two reasons: a full turn
 * comfortably exceeds PHP's default 8 MB post limit, so a single batch would fail on a
 * stock install with a confusing error; and on a flaky connection a dropped frame costs
 * one retry instead of the whole shoot.
 */
class MediaCaptureController extends Controller
{
    /** How long an abandoned shoot is kept before the scheduled cleanup removes it. */
    public const STALE_AFTER_HOURS = 6;

    public function chunk(Request $request, Product $product): JsonResponse
    {
        $this->authorizeStaff($request);

        $data = $request->validate([
            'session' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{8,64}$/'],
            'index' => ['required', 'integer', 'min:0', 'max:59'],
            'frame' => [
                'required',
                'image',
                'mimes:jpeg,jpg,png,webp',
                'mimetypes:image/jpeg,image/png,image/webp',
                'extensions:jpeg,jpg,png,webp',
                'max:8192',
            ],
        ]);

        $dir = $this->sessionDirectory($request, $product, $data['session']);
        File::ensureDirectoryExists($dir);

        $request->file('frame')->move($dir, sprintf('%03d.jpg', $data['index']));

        return response()->json(['received' => $data['index']]);
    }

    public function finalize(Request $request, Product $product, SpinGenerator $generator): JsonResponse
    {
        $this->authorizeStaff($request);

        $data = $request->validate([
            'session' => ['required', 'string', 'regex:/^[A-Za-z0-9\-]{8,64}$/'],
            'mode' => ['required', Rule::in(['spin', 'gallery'])],
            'auto_trim' => ['nullable', 'boolean'],
        ]);

        $dir = $this->sessionDirectory($request, $product, $data['session']);

        // Names are zero-padded indices, so a plain sort is turn order.
        $paths = File::exists($dir) ? File::files($dir) : [];
        $paths = collect($paths)->map(fn ($file) => $file->getPathname())->sort()->values()->all();

        if ($paths === []) {
            return response()->json(['message' => __('naqsha.capture.nothing_uploaded')], 422);
        }

        try {
            if ($data['mode'] === 'gallery') {
                foreach ($paths as $path) {
                    $product->addMedia($path)
                        ->preservingOriginal()
                        ->usingFileName($product->slug.'-'.uniqid().'.jpg')
                        ->toMediaCollection('gallery');
                }

                return response()->json([
                    'mode' => 'gallery',
                    'stored' => count($paths),
                    'message' => __('naqsha.capture.gallery_saved', ['count' => count($paths)]),
                ]);
            }

            if (count($paths) < 2) {
                return response()->json(['message' => __('naqsha.capture.need_more_frames')], 422);
            }

            $stored = $generator->replaceFrames(
                $product,
                $paths,
                autoTrim: $request->boolean('auto_trim', true),
            );

            $product->refresh();

            return response()->json([
                'mode' => 'spin',
                'stored' => $stored,
                'preview_url' => $product->spinPreviewUrl(),
                'message' => __('naqsha.capture.spin_generated', ['count' => $stored]),
            ]);
        } catch (Throwable $e) {
            report($e);

            return response()->json(['message' => __('naqsha.capture.generation_failed')], 500);
        } finally {
            File::deleteDirectory($dir);
        }
    }

    /**
     * A printable dial. Consistent rotation is the difference between a spin that reads as
     * smooth and one that stutters, and the cheapest way to get it is a paper disc under
     * the product with exactly one mark per frame.
     */
    public function guide(Request $request, Product $product): View
    {
        $this->authorizeStaff($request);

        $frames = (int) $request->integer('frames', 24);

        if (! in_array($frames, SpinGenerator::FRAME_COUNT_OPTIONS, true)) {
            $frames = 24;
        }

        return view('filament.turntable-guide', [
            'product' => $product,
            'frames' => $frames,
        ]);
    }

    /** Scoped per user and per product so two people shooting at once cannot collide. */
    protected function sessionDirectory(Request $request, Product $product, string $session): string
    {
        return storage_path(sprintf(
            'app/capture/%d/%d/%s',
            $request->user()->id,
            $product->id,
            $session,
        ));
    }

    protected function authorizeStaff(Request $request): void
    {
        $allowed = $request->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false;

        if (! $allowed) {
            throw new HttpException(403, __('naqsha.capture.not_allowed'));
        }
    }
}
