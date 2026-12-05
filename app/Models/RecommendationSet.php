<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class RecommendationSet extends Model
{
    use HasFactory;
    use HasLocalizedAttributes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'is_active' => 'boolean',
            'discount_percent' => 'decimal:2',
            'sort_order' => 'integer',
        ];
    }

    public function can(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'can_product_id');
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecommendationSetItem::class)->orderBy('sort_order');
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    protected function description(): Attribute
    {
        return Attribute::get(fn () => $this->localized('description'));
    }

    /**
     * Whether any item in the set has been photographed yet.
     *
     * A set is best shown as a grid of its items' pictures, but until photography is done
     * that grid is a wall of identical placeholders, which reads worse than plain names.
     */
    public function hasItemImages(): bool
    {
        return $this->items->contains(
            fn (RecommendationSetItem $item) => $item->product?->getFirstMedia('gallery') !== null
        );
    }

    /** Total pieces the set puts inside the can — must not exceed the can's capacity. */
    public function totalItemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }
}
