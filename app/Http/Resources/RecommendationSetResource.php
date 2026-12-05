<?php

namespace App\Http\Resources;

use App\Models\RecommendationSet;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin RecommendationSet */
class RecommendationSetResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'name' => $this->name,
            'description' => $this->description,
            'discount_percent' => (float) $this->discount_percent,
            'total_item_count' => $this->totalItemCount(),
            'items' => $this->items->map(fn ($item) => [
                'product_id' => $item->hospitality_item_product_id,
                'quantity' => $item->quantity,
                'product' => new ProductResource($item->product),
            ])->values(),
        ];
    }
}
