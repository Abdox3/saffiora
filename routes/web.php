<?php

use App\Http\Controllers\LegalPageController;
use App\Http\Controllers\SitemapController;
use App\Http\Controllers\WebAnalyticsController;
use App\Livewire\Storefront\CanFiller;
use App\Livewire\Storefront\CanPage;
use App\Livewire\Storefront\CartPage;
use App\Livewire\Storefront\CheckoutPage;
use App\Livewire\Storefront\Home;
use App\Livewire\Storefront\OrderConfirmation;
use App\Livewire\Storefront\ProductPage;
use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Storage;

Route::get('/media/{path}', function (string $path) {
    $cleanPath = ltrim(str_replace('\\', '/', $path), '/');

    if ($cleanPath === '' || str_contains($cleanPath, '..')) {
        abort(404);
    }

    $disk = Storage::disk(config('filesystems.media_disk', 'public'));

    if (! $disk->exists($cleanPath)) {
        abort(404);
    }

    return response($disk->get($cleanPath), 200, [
        'Content-Type' => $disk->mimeType($cleanPath) ?: 'application/octet-stream',
        'Cache-Control' => 'public, max-age=31536000, immutable',
    ]);
})->where('path', '.*')->name('media.show');

Route::get('/sitemap.xml', SitemapController::class)->name('sitemap');
Route::view('/coming-soon', 'storefront.coming-soon')->name('storefront.coming-soon');

// Linked from the app stores, so the language can be fixed in the URL.
Route::get('/privacy/{locale?}', [LegalPageController::class, 'privacy'])
    ->whereIn('locale', ['ar', 'en'])
    ->name('legal.privacy');
Route::get('/delete-account/{locale?}', [LegalPageController::class, 'deleteAccount'])
    ->whereIn('locale', ['ar', 'en'])
    ->name('legal.delete-account');

Route::get('/', Home::class)->name('storefront.home');
Route::get('/cans/{slug}', CanPage::class)->name('storefront.can');
Route::get('/products/{slug}', ProductPage::class)->name('storefront.product');
// A can is committed to the cart first, then filled — the line id is what is being filled.
Route::get('/cart/{line}/fill', CanFiller::class)->name('storefront.fill');
Route::get('/cart', CartPage::class)->name('storefront.cart');
Route::get('/checkout', CheckoutPage::class)->name('storefront.checkout');
Route::get('/orders/{orderNumber}', OrderConfirmation::class)->name('storefront.confirmation');

Route::post('/analytics/click', [WebAnalyticsController::class, 'click'])
    ->middleware('throttle:120,1')
    ->name('analytics.click');

// Language switch: Arabic/RTL by default, English/LTR on request.
Route::post('/locale', function (Request $request) {
    $locale = $request->string('locale')->toString();

    if (Locale::isSupported($locale)) {
        $request->session()->put(Locale::SESSION_KEY, $locale);
    }

    return back();
})->name('locale.switch');
