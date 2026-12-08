<?php

namespace App\Http\Controllers;

use App\Enums\FragranceGender;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Product;
use Illuminate\Http\Response;
use Illuminate\Support\Carbon;

class SitemapController extends Controller
{
    public function __invoke(): Response
    {
        $entries = [];

        $latestProductUpdate = Product::query()->active()->max('updated_at');
        $entries[] = [
            'loc' => route('storefront.home'),
            'lastmod' => $latestProductUpdate ? Carbon::parse($latestProductUpdate)->toAtomString() : now()->toAtomString(),
            'changefreq' => 'daily',
            'priority' => '1.0',
            'image' => asset('images/og-saffiora.png'),
            'image_title' => config('naqsha.brand.name_ar').' — '.config('naqsha.brand.name_en'),
        ];

        $categories = Category::query()
            ->active()
            ->orderBy('sort_order')
            ->get(['slug', 'name_ar', 'name_en', 'updated_at']);

        foreach ($categories as $category) {
            $entries[] = [
                'loc' => route('storefront.home', ['category' => $category->slug]),
                'lastmod' => $category->updated_at?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.8',
            ];
        }

        $stockedGenders = Product::query()
            ->regular()
            ->active()
            ->whereNotNull('gender')
            ->distinct()
            ->pluck('gender')
            ->map(fn ($g) => $g instanceof FragranceGender ? $g : FragranceGender::tryFrom((string) $g))
            ->filter()
            ->all();

        foreach (FragranceGender::cases() as $gender) {
            $hasMatch = match ($gender) {
                FragranceGender::Unisex => in_array(FragranceGender::Unisex, $stockedGenders, true),
                default => in_array($gender, $stockedGenders, true) || in_array(FragranceGender::Unisex, $stockedGenders, true),
            };

            if ($hasMatch) {
                $entries[] = [
                    'loc' => route('storefront.home', ['for' => $gender->value]),
                    'lastmod' => $latestProductUpdate ? Carbon::parse($latestProductUpdate)->toAtomString() : null,
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                ];
            }
        }

        $products = Product::query()
            ->regular()
            ->active()
            ->with('media')
            ->orderBy('sort_order')
            ->get();

        foreach ($products as $product) {
            $entries[] = [
                'loc' => route('storefront.product', ['slug' => $product->slug]),
                'lastmod' => $product->updated_at?->toAtomString(),
                'changefreq' => 'weekly',
                'priority' => '0.9',
                'image' => $product->primaryImageUrl('medium'),
                'image_title' => $product->name_ar ?: $product->name_en,
            ];
        }

        if (AppSetting::isCansEnabled()) {
            $cans = Product::query()
                ->cans()
                ->active()
                ->with('media')
                ->orderBy('sort_order')
                ->get();

            foreach ($cans as $can) {
                $entries[] = [
                    'loc' => route('storefront.can', ['slug' => $can->slug]),
                    'lastmod' => $can->updated_at?->toAtomString(),
                    'changefreq' => 'weekly',
                    'priority' => '0.8',
                    'image' => $can->primaryImageUrl('medium'),
                    'image_title' => $can->name_ar ?: $can->name_en,
                ];
            }
        }

        $xml = $this->renderXml($entries);

        return response($xml, 200, [
            'Content-Type' => 'application/xml; charset=UTF-8',
            'Cache-Control' => 'public, max-age=3600',
        ]);
    }

    /**
     * @param  list<array<string, mixed>>  $entries
     */
    private function renderXml(array $entries): string
    {
        $lines = [
            '<?xml version="1.0" encoding="UTF-8"?>',
            '<urlset xmlns="http://www.sitemaps.org/schemas/sitemap/0.9" xmlns:image="http://www.google.com/schemas/sitemap-image/1.1">',
        ];

        foreach ($entries as $entry) {
            $lines[] = '  <url>';
            $lines[] = '    <loc>'.$this->escape((string) $entry['loc']).'</loc>';

            if (! empty($entry['lastmod'])) {
                $lines[] = '    <lastmod>'.$this->escape((string) $entry['lastmod']).'</lastmod>';
            }

            if (! empty($entry['changefreq'])) {
                $lines[] = '    <changefreq>'.$this->escape((string) $entry['changefreq']).'</changefreq>';
            }

            if (! empty($entry['priority'])) {
                $lines[] = '    <priority>'.$this->escape((string) $entry['priority']).'</priority>';
            }

            if (! empty($entry['image'])) {
                $lines[] = '    <image:image>';
                $lines[] = '      <image:loc>'.$this->escape((string) $entry['image']).'</image:loc>';

                if (! empty($entry['image_title'])) {
                    $lines[] = '      <image:title>'.$this->escape((string) $entry['image_title']).'</image:title>';
                }

                $lines[] = '    </image:image>';
            }

            $lines[] = '  </url>';
        }

        $lines[] = '</urlset>';

        return implode("\n", $lines)."\n";
    }

    private function escape(string $value): string
    {
        return htmlspecialchars($value, ENT_XML1 | ENT_QUOTES, 'UTF-8');
    }
}
