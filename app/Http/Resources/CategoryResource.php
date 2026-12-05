<?php

namespace App\Http\Resources;

use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Http\Resources\Json\JsonResource;

/** @mixin Category */
class CategoryResource extends JsonResource
{
    public function toArray(Request $request): array
    {
        return [
            'id' => $this->id,
            'parent_id' => $this->parent_id,
            'slug' => $this->slug,
            'name' => $this->name,
            'name_ar' => $this->name_ar,
            'name_en' => $this->name_en,
            'description' => $this->description,
            'description_ar' => $this->description_ar,
            'description_en' => $this->description_en,
            'is_root' => $this->isRoot(),
            'sort_order' => $this->sort_order,
            'primary_image' => $this->when($this->getFirstMedia('primary_image') !== null, function () {
                $primary = $this->getFirstMedia('primary_image');

                return [
                    'thumb' => $primary->hasGeneratedConversion('thumb') ? $primary->getUrl('thumb') : $primary->getUrl(),
                    'medium' => $primary->hasGeneratedConversion('medium') ? $primary->getUrl('medium') : $primary->getUrl(),
                    'full' => $primary->getUrl(),
                ];
            }),
            'parent' => $this->whenLoaded('parent', fn () => $this->parent ? [
                'id' => $this->parent->id,
                'slug' => $this->parent->slug,
                'name' => $this->parent->name,
                'name_ar' => $this->parent->name_ar,
                'name_en' => $this->parent->name_en,
            ] : null),
            'children' => $this->whenLoaded('children', fn () => CategoryResource::collection($this->children)),
            'products_count' => $this->when(isset($this->products_count), $this->products_count),
        ];
    }
}
