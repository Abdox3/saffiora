<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class RecommendationSetItem extends Model
{
    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'quantity' => 'integer',
            'sort_order' => 'integer',
        ];
    }

    public function set(): BelongsTo
    {
        return $this->belongsTo(RecommendationSet::class, 'recommendation_set_id');
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'hospitality_item_product_id');
    }
}
