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
            'cost_price' => 'decimal:2',
            'is_active' => 'boolean',
            'is_unlimited_stock' => 'boolean',
            'show_stock_left' => 'boolean',
            'low_stock_threshold' => 'integer',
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

    protected function longDescription(): Attribute
    {
        return Attribute::get(fn () => $this->localized('long_description'));
    }

    /**
     * Returns the localized long description HTML/CSS with <script> tags and inline JS handlers stripped.
     */
    public function sanitizedLongDescription(?string $locale = null): string
    {
        $html = trim((string) $this->localized('long_description', $locale));

        if ($html === '') {
            return '';
        }

        // Strip <script> blocks and javascript: URIs while preserving HTML, <style>, <img>, <video>, and <iframe>.
        $html = preg_replace('/<script\b[^>]*>.*?<\/script>/is', '', $html) ?? $html;
        $html = preg_replace('/\son[a-z]+\s*=\s*("[^"]*"|\'[^\']*\'|[^\s>]+)/i', '', $html) ?? $html;
        $html = preg_replace('/javascript\s*:/i', '', $html) ?? $html;

        return trim($html);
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
     * Each option value may optionally adjust the selling price (price_delta) and cost (cost_delta).
     *
     * @return list<array{name_ar: string, name_en: string, values: list<array{value_ar: string, value_en: string, price_delta: float, cost_delta: float}>}>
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
                        'price_delta' => round((float) ($value['price_delta'] ?? 0), 2),
                        'cost_delta' => round((float) ($value['cost_delta'] ?? 0), 2),
                    ])
                    ->filter(fn (array $value) => $value['value_ar'] !== '' || $value['value_en'] !== '')
                    ->values()
                    ->all(),
            ])
            ->filter(fn (array $option) => ($option['name_ar'] !== '' || $option['name_en'] !== '') && $option['values'] !== [])
            ->values()
            ->all();
    }

    /**
     * Base unit cost for this product, falling back to inventory unit_cost when cost_price is unset.
     */
    public function baseCost(): float
    {
        if ($this->cost_price !== null && (float) $this->cost_price > 0) {
            return round((float) $this->cost_price, 2);
        }

        if ($this->relationLoaded('inventory')) {
            return round((float) ($this->inventory?->unit_cost ?? 0), 2);
        }

        return round((float) ($this->inventory()->value('unit_cost') ?? 0), 2);
    }

    /**
     * Resolve total selling-price and cost adjustments for a set of selected option labels.
     *
     * @param  array<string, mixed>  $customFields
     * @return array{price_delta: float, cost_delta: float}
     */
    public function resolveOptionAdjustments(array $customFields = []): array
    {
        if ($customFields === [] || ! $this->hasOptions()) {
            return ['price_delta' => 0.0, 'cost_delta' => 0.0];
        }

        $normalizedFields = [];
        foreach ($customFields as $key => $val) {
            if (! is_string($key) || (! is_string($val) && ! is_numeric($val))) {
                continue;
            }
            $normalizedFields[mb_strtolower(trim($key))] = mb_strtolower(trim((string) $val));
        }

        $priceDelta = 0.0;
        $costDelta = 0.0;

        foreach ($this->optionGroups() as $group) {
            $selectedValue = null;

            foreach ([$group['name_ar'], $group['name_en']] as $candidateKey) {
                $lookup = mb_strtolower(trim($candidateKey));
                if ($lookup !== '' && array_key_exists($lookup, $normalizedFields)) {
                    $selectedValue = $normalizedFields[$lookup];
                    break;
                }
            }

            if ($selectedValue === null) {
                continue;
            }

            foreach ($group['values'] as $value) {
                $ar = mb_strtolower($value['value_ar']);
                $en = mb_strtolower($value['value_en']);

                if (($ar !== '' && $selectedValue === $ar) || ($en !== '' && $selectedValue === $en)) {
                    $priceDelta += $value['price_delta'];
                    $costDelta += $value['cost_delta'];
                    break;
                }
            }
        }

        return [
            'price_delta' => round($priceDelta, 2),
            'cost_delta' => round($costDelta, 2),
        ];
    }

    /**
     * Effective unit selling price including any selected option price increases.
     *
     * @param  array<string, mixed>  $customFields
     */
    public function unitPriceWithOptions(array $customFields = []): float
    {
        $adjustments = $this->resolveOptionAdjustments($customFields);

        return max(0.0, round((float) $this->price + $adjustments['price_delta'], 2));
    }

    /**
     * Effective unit cost including any selected option cost increases.
     *
     * @param  array<string, mixed>  $customFields
     */
    public function unitCostWithOptions(array $customFields = []): float
    {
        $adjustments = $this->resolveOptionAdjustments($customFields);

        return max(0.0, round($this->baseCost() + $adjustments['cost_delta'], 2));
    }

    /**
     * Public-safe options array (includes price_delta, strips internal cost_delta).
     *
     * @return list<array{name_ar: string, name_en: string, values: list<array{value_ar: string, value_en: string, price_delta: float}>}>
     */
    public function publicOptionGroups(): array
    {
        return array_map(fn (array $group): array => [
            'name_ar' => $group['name_ar'],
            'name_en' => $group['name_en'],
            'values' => array_map(fn (array $value): array => [
                'value_ar' => $value['value_ar'],
                'value_en' => $value['value_en'],
                'price_delta' => $value['price_delta'],
            ], $group['values']),
        ], $this->optionGroups());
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
        return AppSetting::isStockLeftVisible() && (bool) ($this->show_stock_left ?? true);
    }

    public function lowStockFireThreshold(): int
    {
        if ($this->low_stock_threshold !== null && (int) $this->low_stock_threshold > 0) {
            return (int) $this->low_stock_threshold;
        }

        return AppSetting::lowStockFireThreshold();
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

    public function isLowStock(?int $threshold = null): bool
    {
        if ($this->is_unlimited_stock) {
            return false;
        }

        $limit = $threshold ?? $this->lowStockFireThreshold();
        $stock = $this->availableStock();

        return $stock > 0 && $stock <= $limit;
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

        // Rich media (images & videos) displayed in the product's long description section.
        $this->addMediaCollection('description_media')
            ->useDisk($disk);
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        // Skip image conversions for spin previews and description videos.
        if ($media?->collection_name === 'spin_preview'
            || ($media?->collection_name === 'description_media' && str_starts_with((string) $media->mime_type, 'video/'))) {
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
