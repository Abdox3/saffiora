<?php

namespace App\Models;

use App\Enums\ProductType;
use App\Enums\SelectionSource;
use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class OrderItem extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'product_type' => ProductType::class,
            'selection_source' => SelectionSource::class,
            'quantity' => 'integer',
            'unit_price' => 'decimal:2',
            'unit_cost' => 'decimal:2',
            'discount_amount' => 'decimal:2',
            'line_total' => 'decimal:2',
            'custom_fields' => 'array',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recommendationSet(): BelongsTo
    {
        return $this->belongsTo(RecommendationSet::class);
    }

    public function can(): BelongsTo
    {
        return $this->belongsTo(OrderItem::class, 'linked_can_order_item_id');
    }

    public function hospitalityItems(): HasMany
    {
        return $this->hasMany(OrderItem::class, 'linked_can_order_item_id');
    }

    protected function productName(): Attribute
    {
        return Attribute::get(fn () => $this->localized('product_name'));
    }
}
