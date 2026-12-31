<?php

use App\Http\Controllers\Api\AnalyticsController;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\CatalogController;
use App\Http\Controllers\Api\DeliveryAuthController;
use App\Http\Controllers\Api\DeliveryOrderController;
use App\Http\Controllers\Api\OrderController;
use App\Models\Product;
use Illuminate\Support\Facades\Route;

Route::prefix('v1')->group(function () {
    Route::get('bootstrap', [CatalogController::class, 'bootstrap']);
    Route::get('categories', [CatalogController::class, 'categories']);
    Route::get('categories/{slug}', [CatalogController::class, 'category']);
    Route::get('cans', [CatalogController::class, 'cans']);
    Route::get('cans/{slug}', [CatalogController::class, 'can']);
    Route::get('products', [CatalogController::class, 'products']);
    Route::get('products/{slug}', [CatalogController::class, 'product']);
    Route::get('items', [CatalogController::class, 'items']);
    Route::get('delivery-zones', [CatalogController::class, 'deliveryZones']);

    // Customer auth & cart persistence
    Route::post('auth/register', [AuthController::class, 'register']);
    Route::post('auth/login', [AuthController::class, 'login']);
    // Password-confirmed, so it is throttled against guessing.
    Route::delete('auth/account', [AuthController::class, 'destroy'])->middleware('throttle:10,1');
    Route::get('cart', [AuthController::class, 'getCart']);
    Route::post('cart/sync', [AuthController::class, 'saveCart']);

    // Authenticated customer orders list
    Route::get('orders', [OrderController::class, 'index']);

    // No payment gateway gates checkout, so order creation is throttled.
    Route::post('orders', [OrderController::class, 'store'])->middleware('throttle:10,60');
    // Each of these is gated on the order's phone number, so they are throttled against guessing.
    Route::middleware('throttle:20,1')->group(function () {
        Route::get('orders/{orderNumber}', [OrderController::class, 'show']);
        Route::post('orders/{orderNumber}/pay', [OrderController::class, 'pay']);
        Route::post('orders/{orderNumber}/reviews', [OrderController::class, 'review']);
    });
    Route::get('products/{product}/reviews', function (Product $product) {
        return response()->json([
            'average_rating' => $product->averageRating(),
            'reviews_count' => $product->reviewsCount(),
            'reviews' => $product->approvedReviews()->latest()->get()->map(fn ($r) => [
                'id' => $r->id,
                'author_key' => $r->authorKey(),
                'customer_name' => $r->customer_name,
                'rating' => $r->rating,
                'comment' => $r->comment,
                'created_at' => $r->created_at?->toIso8601String(),
            ]),
        ]);
    });

    Route::post('events', [AnalyticsController::class, 'store'])->middleware('throttle:120,1');

    // Delivery driver mobile app API
    Route::prefix('delivery')->group(function () {
        Route::post('login', [DeliveryAuthController::class, 'login'])->middleware('throttle:20,1');
        Route::post('logout', [DeliveryAuthController::class, 'logout']);
        Route::get('me', [DeliveryAuthController::class, 'me']);
        Route::post('device-token', [DeliveryAuthController::class, 'updateDeviceToken']);

        Route::get('notifications', [DeliveryOrderController::class, 'notifications']);
        Route::get('orders/available', [DeliveryOrderController::class, 'available']);
        Route::get('orders/mine', [DeliveryOrderController::class, 'mine']);
        Route::get('orders/{order}', [DeliveryOrderController::class, 'show']);
        Route::post('orders/{order}/claim', [DeliveryOrderController::class, 'claim']);
        Route::delete('orders/{order}/claim', [DeliveryOrderController::class, 'unclaim']);
        Route::post('orders/{order}/outcome', [DeliveryOrderController::class, 'outcome']);
    });
});
