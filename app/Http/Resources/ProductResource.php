<?php

namespace App\Http\Resources;

use App\Models\Product;
use App\Support\Locale;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Product */
class ProductResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'slug' => $this->slug,
            'type' => $this->type->value,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description' => $this->description,
            'long_description' => $this->sanitizedLongDescription() ?: null,
            'price' => (float) $this->price,
            'brand' => $this->brand,
            'gender' => $this->gender?->value,
            'gender_label' => $this->gender?->label(),
            'concentration' => $this->concentration?->value,
            'concentration_label' => $this->concentration?->label(),
            'notes' => [
                'top' => $this->noteList('top'),
                'heart' => $this->noteList('heart'),
                'base' => $this->noteList('base'),
            ],
            'sku' => $this->sku,
            'min_order_qty' => $this->minOrderQty(),
            'capacity' => $this->isCan() ? $this->maxHospitalityItems() : null,
            'material' => $this->whenLoaded('canSpec', fn () => $this->canSpec?->material),
            'length' => $this->length ? (float) $this->length : null,
            'width' => $this->width ? (float) $this->width : null,
            'height' => $this->height ? (float) $this->height : null,
            'weight' => $this->weight ? (float) $this->weight : null,
            'is_unlimited_stock' => (bool) $this->is_unlimited_stock,
            'show_stock_left' => $this->shouldShowStockLeft(),
            'low_stock_threshold' => $this->lowStockFireThreshold(),
            'available_stock' => $this->is_unlimited_stock ? 999999 : $this->when(
                $this->relationLoaded('inventory'),
                fn () => max(0, (int) ($this->inventory?->current_stock - $this->inventory?->reserved_stock)),
            ),
            'stock_warning' => $this->when(
                ! $this->is_unlimited_stock && $this->shouldShowStockLeft() && $this->relationLoaded('inventory') && $this->isLowStock(),
                function () {
                    $stock = max(0, (int) ($this->inventory?->current_stock - $this->inventory?->reserved_stock));

                    return [
                        'is_low_stock' => true,
                        'remaining_quantity' => $stock,
                        'badge_ar' => '🔥 '.Locale::formatRemainingStock($stock, 'ar'),
                        'badge_en' => '🔥 '.Locale::formatRemainingStock($stock, 'en'),
                    ];
                },
            ),
            'primary_image' => $this->when($this->getFirstMedia('primary_image') !== null, function () {
                $primary = $this->getFirstMedia('primary_image');

                return [
                    'thumb' => $primary->hasGeneratedConversion('thumb') ? $primary->getUrl('thumb') : $primary->getUrl(),
                    'medium' => $primary->hasGeneratedConversion('medium') ? $primary->getUrl('medium') : $primary->getUrl(),
                    'full' => $primary->hasGeneratedConversion('full') ? $primary->getUrl('full') : $primary->getUrl(),
                ];
            }),
            'images' => $this->getMedia('gallery')->map(fn ($media) => [
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'medium' => $media->hasGeneratedConversion('medium') ? $media->getUrl('medium') : $media->getUrl(),
                'full' => $media->hasGeneratedConversion('full') ? $media->getUrl('full') : $media->getUrl(),
            ])->values(),
            'description_media' => $this->getMedia('description_media')->map(fn ($media) => [
                'id' => $media->id,
                'url' => $media->getUrl(),
                'mime_type' => $media->mime_type,
                'is_video' => str_starts_with((string) $media->mime_type, 'video/'),
            ])->values(),
            'frames_360' => $this->getMedia('frames_360')->map(fn ($media) => $media->getUrl())->values(),
            // One looping file, for list views and anywhere a spin has to travel as an image.
            'spin_preview' => $this->spinPreviewUrl(),
            'tags' => $this->whenLoaded('tags', fn () => $this->tags->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'name_ar' => $tag->name_ar,
                'name_en' => $tag->name_en,
                'color' => $tag->color,
            ])->values(), $this->tags()->get()->map(fn ($tag) => [
                'id' => $tag->id,
                'name' => $tag->name,
                'name_ar' => $tag->name_ar,
                'name_en' => $tag->name_en,
                'color' => $tag->color,
            ])->values()),
            'categories' => $this->whenLoaded('categories', fn () => $this->categories->map(fn ($cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->name,
                'name_ar' => $cat->name_ar,
                'name_en' => $cat->name_en,
                'parent_id' => $cat->parent_id,
            ])->values(), $this->categories()->get()->map(fn ($cat) => [
                'id' => $cat->id,
                'slug' => $cat->slug,
                'name' => $cat->name,
                'name_ar' => $cat->name_ar,
                'name_en' => $cat->name_en,
                'parent_id' => $cat->parent_id,
            ])->values()),
            'options' => $this->publicOptionGroups(),
            'custom_fields' => $this->custom_fields ?? [],
            'average_rating' => $this->averageRating(),
            'reviews_count' => $this->reviewsCount(),
        ];
    }
}
