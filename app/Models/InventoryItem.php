<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class InventoryItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'current_stock' => 'integer',
            'reserved_stock' => 'integer',
            'reorder_threshold' => 'integer',
            'reorder_qty' => 'integer',
            'unit_cost' => 'decimal:2',
            'last_restocked_at' => 'datetime',
        ];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    /** Stock that can still be promised to a new order. */
    protected function availableStock(): Attribute
    {
        return Attribute::get(fn () => $this->current_stock - $this->reserved_stock);
    }

    protected function isLow(): Attribute
    {
        return Attribute::get(fn () => $this->current_stock <= $this->reorder_threshold);
    }

    #[Scope]
    protected function low(Builder $query): void
    {
        $query->whereColumn('current_stock', '<=', 'reorder_threshold');
    }
}
