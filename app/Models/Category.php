<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Support\Collection;
use Illuminate\Support\Str;
use Spatie\Image\Enums\Fit;
use Spatie\MediaLibrary\HasMedia;
use Spatie\MediaLibrary\InteractsWithMedia;
use Spatie\MediaLibrary\MediaCollections\Models\Media;

class Category extends Model implements HasMedia
{
    use HasFactory;
    use HasLocalizedAttributes;
    use InteractsWithMedia;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'sort_order' => 'integer',
            'parent_id' => 'integer',
        ];
    }

    protected static function booted(): void
    {
        static::saving(function (Category $category) {
            if (empty($category->slug)) {
                $base = ! empty($category->name_en) ? $category->name_en : $category->name_ar;
                $category->slug = Str::slug($base);
            }
        });
    }

    public function parent(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'parent_id');
    }

    public function children(): HasMany
    {
        return $this->hasMany(Category::class, 'parent_id')->orderBy('sort_order');
    }

    public function products(): BelongsToMany
    {
        return $this->belongsToMany(Product::class);
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn () => $this->localized('description'));
    }

    public function isRoot(): bool
    {
        return $this->parent_id === null;
    }

    public function hierarchicalName(string $locale = 'ar'): string
    {
        $nameField = $locale === 'en' && ! empty($this->name_en) ? $this->name_en : $this->name_ar;

        if ($this->parent_id && $this->parent) {
            return $this->parent->hierarchicalName($locale).' > '.$nameField;
        }

        return $nameField;
    }

    public function allDescendantIds(): Collection
    {
        $ids = collect([$this->id]);

        foreach ($this->children as $child) {
            $ids = $ids->merge($child->allDescendantIds());
        }

        return $ids->unique();
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    #[Scope]
    protected function root(Builder $query): void
    {
        $query->whereNull('parent_id');
    }

    public function primaryImageUrl(?string $conversion = null): ?string
    {
        $primary = $this->getFirstMedia('primary_image');
        if (! $primary) {
            return null;
        }

        return $conversion && $primary->hasGeneratedConversion($conversion)
            ? $primary->getUrl($conversion)
            : $primary->getUrl();
    }

    public function registerMediaCollections(): void
    {
        $this->addMediaCollection('primary_image')
            ->useDisk(config('filesystems.media_disk', 'public'))
            ->singleFile();
    }

    public function registerMediaConversions(?Media $media = null): void
    {
        $this->addMediaConversion('thumb')
            ->fit(Fit::Contain, 240, 240)
            ->nonQueued();

        $this->addMediaConversion('medium')
            ->fit(Fit::Contain, 720, 720)
            ->nonQueued();
    }
}
