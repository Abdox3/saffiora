<?php

namespace App\Http\Controllers\Api;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Http\Controllers\Controller;
use App\Http\Resources\CategoryResource;
use App\Http\Resources\DeliveryZoneResource;
use App\Http\Resources\ProductResource;
use App\Http\Resources\RecommendationSetResource;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\DeliveryZone;
use App\Models\Product;
use App\Services\Catalog\SetAvailability;
use App\Support\Locale;
use App\Support\ShamCash;
use App\Support\StoreDetails;
use Illuminate\Http\JsonResponse;

class CatalogController extends Controller
{
    /** Everything the app needs on first launch, in one round trip for slow connections. */
    public function bootstrap(): JsonResponse
    {
        return response()->json([
            'brand' => [
                'ar' => config('naqsha.brand.name_ar'),
                'en' => config('naqsha.brand.name_en'),
            ],
            'locales' => collect(config('naqsha.locales'))
                ->map(fn (array $config, string $code) => [
                    'code' => $code,
                    'native' => $config['native'],
                    'direction' => $config['direction'],
                ])->values(),
            'default_locale' => config('app.locale'),
            'currency' => [
                'code' => config('naqsha.currency.code'),
                'symbol' => Locale::currencySymbol(),
            ],
            'payment_methods' => collect(PaymentMethod::available())
                ->map(fn (PaymentMethod $method) => [
                    'value' => $method->value,
                    'label' => $method->label(),
                ])->values(),
            'fulfillment_types' => collect(FulfillmentType::cases())
                ->map(fn (FulfillmentType $type) => [
                    'value' => $type->value,
                    'label' => $type->label(),
                ])->values(),
            'pickup_info' => [
                'branch_name_ar' => __('naqsha.checkout.pickup_from', ['brand' => Locale::brand('ar')], 'ar'),
                'branch_name_en' => __('naqsha.checkout.pickup_from', ['brand' => Locale::brand('en')], 'en'),
                'address_ar' => StoreDetails::address('ar'),
                'address_en' => StoreDetails::address('en'),
                'phone' => config('naqsha.checkout.whatsapp_number'),
                'hours_ar' => StoreDetails::hours('ar'),
                'hours_en' => StoreDetails::hours('en'),
            ],
            'sham_cash_enabled' => ShamCash::isAvailable(),
            'sham_cash_account' => ShamCash::isAvailable() ? ShamCash::account() : null,
            'sham_cash_account_name' => ShamCash::isAvailable() ? ShamCash::accountName() : null,
            'sham_cash_qr_url' => ShamCash::isAvailable() ? ShamCash::qrUrl() : null,
            'whatsapp_number' => config('naqsha.checkout.whatsapp_number'),
            'reservation_hours' => (int) config('naqsha.inventory.reservation_hours'),
            'cans_enabled' => AppSetting::isCansEnabled(),
            'can_items_enabled' => AppSetting::isCanItemsEnabled(),
            'delivery_zones' => DeliveryZoneResource::collection(
                DeliveryZone::active()->orderBy('sort_order')->get()
            ),
            'categories' => CategoryResource::collection(
                Category::active()->root()->with(['children' => fn ($q) => $q->active()->orderBy('sort_order'), 'media'])->orderBy('sort_order')->get()
            ),
        ]);
    }

    public function categories()
    {
        $query = Category::query()->active()->orderBy('sort_order');

        if (request()->boolean('root_only', true)) {
            $query->root()->with(['children' => fn ($q) => $q->active()->orderBy('sort_order'), 'media']);
        } else {
            $query->with(['parent', 'media']);
        }

        return CategoryResource::collection($query->get());
    }

    public function category(string $slug): JsonResponse
    {
        $category = Category::query()
            ->active()
            ->with(['parent', 'children' => fn ($q) => $q->active()->orderBy('sort_order'), 'media'])
            ->withCount('products')
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => (new CategoryResource($category))->resolve(request()),
        ]);
    }

    public function cans()
    {
        $query = Product::query()
            ->cans()
            ->active()
            ->with(['canSpec', 'inventory', 'media', 'categories', 'tags']);

        if ($cat = request('category')) {
            $query->inCategory($cat);
        }

        return ProductResource::collection($query->orderBy('sort_order')->get());
    }

    public function can(string $slug, SetAvailability $availability): JsonResponse
    {
        $can = Product::query()
            ->cans()
            ->active()
            ->with(['canSpec', 'inventory', 'media', 'categories', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => (new ProductResource($can))->resolve(request()),
            'recommendation_sets' => AppSetting::isCanItemsEnabled()
                ? RecommendationSetResource::collection(
                    $availability->availableSetsFor($can)
                )->resolve(request())
                : [],
        ]);
    }

    public function products()
    {
        $query = Product::query()
            ->regular()
            ->active()
            ->with(['inventory', 'media', 'categories', 'tags']);

        if ($cat = request('category')) {
            $query->inCategory($cat);
        }

        return ProductResource::collection($query->orderBy('sort_order')->get());
    }

    public function product(string $slug): JsonResponse
    {
        $product = Product::query()
            ->regular()
            ->active()
            ->with(['inventory', 'media', 'categories', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        return response()->json([
            'data' => (new ProductResource($product))->resolve(request()),
        ]);
    }

    public function items()
    {
        if (! AppSetting::isCanItemsEnabled()) {
            return ProductResource::collection(collect());
        }

        $query = Product::query()
            ->hospitalityItems()
            ->active()
            ->with(['inventory', 'media', 'categories', 'tags']);

        if ($cat = request('category')) {
            $query->inCategory($cat);
        }

        return ProductResource::collection($query->orderBy('sort_order')->get());
    }

    public function deliveryZones()
    {
        return DeliveryZoneResource::collection(
            DeliveryZone::active()->orderBy('sort_order')->get()
        );
    }
}
