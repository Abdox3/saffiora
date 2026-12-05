<?php

namespace App\Models;

use App\Enums\FragranceConcentration;
use App\Enums\FragranceGender;
use App\Enums\ProductType;
use App\Models\Concerns\HasLocalizedAttributes;
use App\Support\Locale;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Support\Collection;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Product extends Model implements HasMedia
{
    use HasFactory;
    use HasLocalizedAttributes;
    use InteractsWithMedia;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'type' => ProductType::class,
            'gender' => FragranceGender::class,
            'concentration' => FragranceConcentration::class,
            'notes' => 'array',
            'price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_unlimited_stock' => 'boolean',
            'show_stock_left' => 'boolean',
            'min_order_qty' => 'integer',
            'sort_order' => 'integer',
            'length' => 'decimal:2',
            'width' => 'decimal:2',
            'height' => 'decimal:2',
            'weight' => 'decimal:2',
            'custom_fields' => 'array',
            'options' => 'array',
        ];
    }

    public function categories(): BelongsToMany
    {
        return $this->belongsToMany(Category::class);
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class);
    }

    public function canSpec(): HasOne
    {
        return $this->hasOne(CanSpec::class);
    }

    public function recommendationSets(): HasMany
    {
        return $this->hasMany(RecommendationSet::class, 'can_product_id');
    }

    public function recommendationSetItems(): HasMany
    {
        return $this->hasMany(RecommendationSetItem::class, 'hospitality_item_product_id');
    }

    public function inventory(): HasOne
    {
        return $this->hasOne(InventoryItem::class);
    }

    public function stockMovements(): HasMany
    {
        return $this->hasMany(StockMovement::class);
    }

    public function orderItems(): HasMany
    {
        return $this->hasMany(OrderItem::class);
    }

    public function reviews(): HasMany
    {
        return $this->hasMany(Review::class);
    }

    public function approvedReviews(): HasMany
    {
        return $this->hasMany(Review::class)->where('is_approved', true);
    }

    public function averageRating(): float
    {
        return round((float) ($this->approvedReviews()->avg('rating') ?? 0), 1);
    }

    public function reviewsCount(): int
    {
        return $this->approvedReviews()->count();
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn () => $this->localized('description'));
    }

    public function minOrderQty(): int
    {
        return max(1, (int) ($this->min_order_qty ?: 1));
    }

    public function isCan(): bool
    {
        return $this->type === ProductType::Can;
    }

    public function isRegular(): bool
    {
        return $this->type === ProductType::Regular;
    }

    public function spinFrameCount(): int
    {
        return $this->getMedia('frames_360')->count();
    }

    public function spinPreviewUrl(): ?string
    {
        return $this->getFirstMedia('spin_preview')?->getUrl();
    }

    public function maxHospitalityItems(): int
    {
        return (int) ($this->canSpec?->max_hospitality_items ?? 0);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function cans(Builder $query): void
    {
        $query->where('type', ProductType::Can);
    }

    #[Scope]
    protected function hospitalityItems(Builder $query): void
    {
        $query->where('type', ProductType::HospitalityItem);
    }

    #[Scope]
    protected function regular(Builder $query): void
    {
        $query->where('type', ProductType::Regular);
    }

    #[Scope]
    protected function inCategory(Builder $query, int|string|Category $category, bool $includeSubcategories = true): void
    {
        $cat = $category instanceof Category
            ? $category
            : (is_numeric($category) ? Category::find($category) : Category::where('slug', $category)->first());

        if (! $cat) {
            return;
        }

        $categoryIds = $includeSubcategories ? $cat->allDescendantIds() : collect([$cat->id]);

        $query->whereHas('categories', function (Builder $q) use ($categoryIds) {
            $q->whereIn('categories.id', $categoryIds);
        });
    }

    public function primaryImageUrl(?string $conversion = null): ?string
    {
        $primary = $this->getFirstMedia('primary_image');
        if ($primary) {
            return $conversion && $primary->hasGeneratedConversion($conversion)
                ? $primary->getUrl($conversion)
                : $primary->getUrl();
        }

        $firstGallery = $this->getFirstMedia('gallery');
        if ($firstGallery) {
            return $conversion && $firstGallery->hasGeneratedConversion($conversion)
                ? $firstGallery->getUrl($conversion)
                : $firstGallery->getUrl();
        }

        return null;
    }

    /** @return Collection<int, array{id: int, thumb: string, medium: string, full: string, is_primary: bool}> */
    public function allImages(): Collection
    {
        $images = collect();

        $primary = $this->getFirstMedia('primary_image');
        if ($primary) {
            $images->push([
                'id' => $primary->id,
                'thumb' => $primary->hasGeneratedConversion('thumb') ? $primary->getUrl('thumb') : $primary->getUrl(),
                'medium' => $primary->hasGeneratedConversion('medium') ? $primary->getUrl('medium') : $primary->getUrl(),
                'full' => $primary->hasGeneratedConversion('full') ? $primary->getUrl('full') : $primary->getUrl(),
                'is_primary' => true,
            ]);
        }

        foreach ($this->getMedia('gallery') as $media) {
            if ($primary && $media->id === $primary->id) {
                continue;
            }
            $images->push([
                'id' => $media->id,
                'thumb' => $media->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media->getUrl(),
                'medium' => $media->hasGeneratedConversion('medium') ? $media->getUrl('medium') : $media->getUrl(),
                'full' => $media->hasGeneratedConversion('full') ? $media->getUrl('full') : $media->getUrl(),
                'is_primary' => false,
            ]);
        }

        return $images;
    }

    /**
     * One layer of the scent pyramid in the current language.
     *
     * @param  'top'|'heart'|'base'  $layer
     * @return list<string>
     */
    public function noteList(string $layer, ?string $locale = null): array
    {
        $layerNotes = (array) ($this->notes[$layer] ?? []);
        $text = Locale::pick($layerNotes['ar'] ?? '', $layerNotes['en'] ?? '', $locale);

        return collect(preg_split('/\s*[,،]\s*/u', $text) ?: [])
            ->map(fn (string $note) => trim($note))
            ->filter()
            ->values()
            ->all();
    }

    public function hasNotes(): bool
    {
        return collect(['top', 'heart', 'base'])->contains(fn (string $layer) => $this->noteList($layer) !== []);
    }

    #[Scope]
    protected function forGender(Builder $query, FragranceGender $gender): void
    {
        // A unisex fragrance belongs in both the women's and the men's edit.
        $query->whereIn('gender', $gender === FragranceGender::Unisex
            ? [FragranceGender::Unisex->value]
            : [$gender->value, FragranceGender::Unisex->value]);
    }

    /**
     * The product's choices (a colour, a size…), cleaned of blank labels and empty options.
     * Choices do not change the price.
     *
     * @return list<array{name_ar: string, name_en: string, values: list<array{value_ar: string, value_en: string}>}>
     */
    public function optionGroups(): array
    {
        return collect($this->options ?? [])
            ->map(fn (array $option): array => [
                'name_ar' => trim((string) ($option['name_ar'] ?? '')),
                'name_en' => trim((string) ($option['name_en'] ?? '')),
                'values' => collect($option['values'] ?? [])
                    ->map(fn (array $value): array => [
                        'value_ar' => trim((string) ($value['value_ar'] ?? '')),
                        'value_en' => trim((string) ($value['value_en'] ?? '')),
                    ])
                    ->filter(fn (array $value) => $value['value_ar'] !== '' || $value['value_en'] !== '')
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $option) => ($option['name_ar'] !== '' || $option['name_en'] !== '') && $option['values'] !== [])
            ->values()
            ->all();
    }

    public function hasOptions(): bool
    {
        return $this->optionGroups() !== [];
    }

    public function isUnlimitedStock(): bool
    {
        return (bool) $this->is_unlimited_stock;
    }

    public function shouldShowStockLeft(): bool
    {
        return (bool) ($this->show_stock_left ?? true);
    }

    public function availableStock(): int
    {
        if ($this->is_unlimited_stock) {
            return 999999;
        }

        if ($this->relationLoaded('inventory')) {
            return max(0, (int) (($this->inventory?->current_stock ?? 0) - ($this->inventory?->reserved_stock ?? 0)));
        }

        return max(0, (int) ($this->inventory()->value('current_stock') - $this->inventory()->value('reserved_stock')));
    }

    public function isLowStock(int $threshold = 100): bool
    {
        if ($this->is_unlimited_stock) {
            return false;
        }

        $stock = $this->availableStock();

        return $stock > 0 && $stock < $threshold;
    }

    public function remainingStockLabel(?string $locale = null): string
    {
        return Locale::formatRemainingStock($this->availableStock(), $locale);
    }

    public function registerMediaCollections(): void
    {
        $disk = config('filesystems.media_disk', 'public');

        $this->addMediaCollection('primary_image')
            ->useDisk($disk)
            ->singleFile();

        $this->addMediaCollection('gallery')
            ->useDisk($disk);

        // Ordered frames of a 360° spin; order_index is the media `order_column`.
        $this->addMediaCollection('frames_360')
            ->useDisk($disk);

        // A single looping animation built from the frames above — used on cards, in the
        // app's list view, and anywhere a spin has to survive being shared as one file.
        $this->addMediaCollection('spin_preview')
            ->useDisk($disk)
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // The spin preview is already sized and encoded by the generator; re-encoding it
        // through a conversion would flatten the animation to a single frame.
        if ($media?->collection_name === 'spin_preview') {
            return;
        }

        // Spin frames arrive already normalized to a uniform square, and there can be three
        // dozen of them per product. They get one small thumbnail for the review strip and
        // nothing else, so a capture upload does not turn into a hundred image conversions.
        if ($media?->collection_name === 'frames_360') {
            $this->addMediaConversion('thumb')
                ->fit(Fit::Contain, 160, 160)
                ->nonQueued();

            return;
        }

        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 240, 240)
            ->nonQueued();

        $this->addMediaConversion('medium')
            ->fit(Fit::Contain, 720, 720)
            ->nonQueued();

        $this->addMediaConversion('full')
            ->fit(Fit::Contain, 1600, 1600)
            ->nonQueued();
    }
}
