<?php

namespace App\Support;

use App\Models\Product;
use Illuminate\Support\Str;

final class Seo
{
    public static function defaultDescription(): string
    {
        return ShamCash::isAvailable()
            ? __('naqsha.store.meta_description')
            : __('naqsha.store.meta_description_cod');
    }

    public static function defaultImage(): string
    {
        return asset('images/og-saffiora.png').'?v=2';
    }

    public static function summarize(?string $text, int $limit = 160): string
    {
        $clean = trim(preg_replace('/\s+/u', ' ', strip_tags((string) $text)) ?? '');

        if ($clean === '') {
            return self::defaultDescription();
        }

        return Str::limit($clean, $limit, '…');
    }

    /**
     * Store + WebSite JSON-LD schemas for rich brand identity in search engines.
     *
     * @return list<array<string, mixed>>
     */
    public static function storeSchemas(): array
    {
        $homeUrl = route('storefront.home');
        $brand = Locale::brand();
        $phone = config('naqsha.checkout.whatsapp_number');

        $store = [
            '@context' => 'https://schema.org',
            '@type' => 'Store',
            'name' => $brand,
            'alternateName' => array_values(array_unique(array_filter([
                Locale::brand('ar'),
                Locale::brand('en'),
            ]))),
            'url' => $homeUrl,
            'logo' => asset('images/brand/logo_h_black.svg'),
            'image' => self::defaultImage(),
            'description' => self::defaultDescription(),
            'address' => [
                '@type' => 'PostalAddress',
                'streetAddress' => StoreDetails::address(),
                'addressLocality' => 'Aleppo',
                'addressCountry' => 'SY',
            ],
            'openingHours' => StoreDetails::hours('en'),
            'priceRange' => config('naqsha.currency.code', 'SYP'),
        ];

        if (filled($phone)) {
            $store['telephone'] = $phone;
        }

        $website = [
            '@context' => 'https://schema.org',
            '@type' => 'WebSite',
            'name' => $brand,
            'url' => $homeUrl,
            'inLanguage' => array_keys(config('naqsha.locales', ['ar' => [], 'en' => []])),
        ];

        return [$store, $website];
    }

    /**
     * Full layout SEO payload for a regular product or gift can page.
     *
     * @return array<string, mixed>
     */
    public static function productLayoutData(Product $product, string $canonicalUrl, bool $inStock): array
    {
        $description = self::summarize($product->description);
        $images = $product->allImages()
            ->pluck('medium')
            ->filter()
            ->values()
            ->all();

        $primaryImage = $images[0] ?? self::defaultImage();
        $currency = config('naqsha.currency.code', 'SYP');
        $brandName = $product->brand ?: Locale::brand();

        $productSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'Product',
            'name' => $product->name,
            'description' => $description,
            'sku' => $product->sku,
            'url' => $canonicalUrl,
            'image' => $images !== [] ? $images : [$primaryImage],
            'brand' => [
                '@type' => 'Brand',
                'name' => $brandName,
            ],
            'offers' => [
                '@type' => 'Offer',
                'url' => $canonicalUrl,
                'priceCurrency' => $currency,
                'price' => number_format((float) $product->price, 2, '.', ''),
                'availability' => $inStock
                    ? 'https://schema.org/InStock'
                    : 'https://schema.org/OutOfStock',
                'itemCondition' => 'https://schema.org/NewCondition',
                'seller' => [
                    '@type' => 'Organization',
                    'name' => Locale::brand(),
                ],
            ],
        ];

        $approvedReviews = $product->relationLoaded('approvedReviews')
            ? $product->approvedReviews
            : collect();

        if ($approvedReviews->isNotEmpty()) {
            $productSchema['aggregateRating'] = [
                '@type' => 'AggregateRating',
                'ratingValue' => round((float) $approvedReviews->avg('rating'), 1),
                'reviewCount' => $approvedReviews->count(),
                'bestRating' => 5,
                'worstRating' => 1,
            ];

            $productSchema['review'] = $approvedReviews->take(5)->map(fn ($review) => [
                '@type' => 'Review',
                'author' => [
                    '@type' => 'Person',
                    'name' => $review->customer_name ?: $review->user?->name ?: Locale::brand(),
                ],
                'datePublished' => $review->created_at?->toDateString(),
                'reviewRating' => [
                    '@type' => 'Rating',
                    'ratingValue' => (int) $review->rating,
                    'bestRating' => 5,
                    'worstRating' => 1,
                ],
                'reviewBody' => $review->comment ?: '',
            ])->values()->all();
        }

        $breadcrumbSchema = [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => [
                [
                    '@type' => 'ListItem',
                    'position' => 1,
                    'name' => Locale::brand(),
                    'item' => route('storefront.home'),
                ],
                [
                    '@type' => 'ListItem',
                    'position' => 2,
                    'name' => $product->name,
                    'item' => $canonicalUrl,
                ],
            ],
        ];

        return [
            'metaDescription' => $description,
            'canonicalUrl' => $canonicalUrl,
            'ogType' => 'product',
            'ogImage' => $primaryImage,
            'ogImageAlt' => $product->name,
            'productMeta' => [
                'price' => number_format((float) $product->price, 2, '.', ''),
                'currency' => $currency,
                'availability' => $inStock ? 'in stock' : 'out of stock',
                'brand' => $brandName,
            ],
            'jsonLd' => [$productSchema, $breadcrumbSchema],
        ];
    }
}
