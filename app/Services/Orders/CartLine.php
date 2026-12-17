<?php

namespace App\Services\Orders;

use App\Enums\SelectionSource;
use App\Models\Product;
use App\Models\RecommendationSet;
use Illuminate\Support\Collection;

/**
 * One configured can in the cart: the can itself, how many of it, and the hospitality
 * items inside a single can. The can quantity cascades onto every item.
 */
class CartLine
{
    /** @param  Collection<int, array{product: Product, quantity: int}>  $items */
    public function __construct(
        public readonly string $id,
        public readonly Product $can,
        public readonly int $quantity,
        public readonly Collection $items,
        public readonly SelectionSource $source,
        public readonly ?RecommendationSet $set = null,
        public readonly array $customFields = [],
    ) {}

    public function isRegular(): bool
    {
        return $this->can->isRegular();
    }

    /** A can that is in the cart but has not been filled yet. */
    public function isEmpty(): bool
    {
        return ! $this->isRegular() && $this->items->isEmpty();
    }

    public function itemCount(): int
    {
        return (int) $this->items->sum('quantity');
    }

    public function unitPrice(): float
    {
        return $this->can->unitPriceWithOptions($this->customFields);
    }

    public function unitCost(): float
    {
        return $this->can->unitCostWithOptions($this->customFields);
    }

    public function canSubtotal(): float
    {
        return round($this->unitPrice() * $this->quantity, 2);
    }

    public function itemsSubtotal(): float
    {
        return $this->items->sum(
            fn (array $row) => (float) $row['product']->price * $row['quantity'] * $this->quantity
        );
    }

    public function subtotal(): float
    {
        return $this->canSubtotal() + $this->itemsSubtotal();
    }

    /** The bundle discount only applies when the curated set is taken as-is. */
    public function discount(): float
    {
        if ($this->source !== SelectionSource::SetAccepted || $this->set === null) {
            return 0.0;
        }

        return round($this->subtotal() * ((float) $this->set->discount_percent / 100), 2);
    }

    public function total(): float
    {
        return round($this->subtotal() - $this->discount(), 2);
    }

    /**
     * Total pieces of each product this line consumes, can quantity already cascaded.
     *
     * @return array<int, int>
     */
    public function productQuantities(): array
    {
        $quantities = [$this->can->id => $this->quantity];

        foreach ($this->items as $row) {
            $productId = $row['product']->id;
            $quantities[$productId] = ($quantities[$productId] ?? 0) + ($row['quantity'] * $this->quantity);
        }

        return $quantities;
    }
}
