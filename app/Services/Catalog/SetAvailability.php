<?php

namespace App\Services\Catalog;

use App\Models\Product;
use App\Models\RecommendationSet;
use App\Models\RecommendationSetItem;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Collection;

/**
 * A recommendation set is only worth showing if every item in it can actually be shipped —
 * otherwise the storefront recommends something the warehouse cannot fulfil.
 */
class SetAvailability
{
    public function __construct(protected InventoryService $inventory) {}

    public function isAvailable(RecommendationSet $set, int $canQuantity = 1): bool
    {
        return $this->missingItems($set, $canQuantity)->isEmpty();
    }

    /** @return Collection<int, RecommendationSetItem> */
    public function missingItems(RecommendationSet $set, int $canQuantity = 1): Collection
    {
        $set->loadMissing('items.product');

        $availability = $this->inventory->availableFor(
            $set->items->pluck('hospitality_item_product_id')
        );

        return $set->items->filter(function ($item) use ($availability, $canQuantity) {
            $needed = $item->quantity * max(1, $canQuantity);

            return ! $item->product?->is_active
                || ($availability[$item->hospitality_item_product_id] ?? 0) < $needed;
        })->values();
    }

    /**
     * Sets a customer may be shown for a can: active, within capacity, and fully in stock
     * when the config demands it.
     *
     * @return Collection<int, RecommendationSet>
     */
    public function availableSetsFor(Product $can, int $canQuantity = 1): Collection
    {
        $sets = $can->recommendationSets()
            ->active()
            // Media comes along because every surface that shows a set shows its items'
            // pictures, and a set of five items would otherwise be five extra queries each.
            ->with(['items.product.inventory', 'items.product.media'])
            ->orderBy('sort_order')
            ->get()
            ->filter(fn (RecommendationSet $set) => $set->totalItemCount() <= $can->maxHospitalityItems());

        if (config('naqsha.inventory.block_out_of_stock_sets', true)) {
            $sets = $sets->filter(fn (RecommendationSet $set) => $this->isAvailable($set, $canQuantity));
        }

        return $sets->values();
    }
}
