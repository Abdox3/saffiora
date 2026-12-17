<?php

namespace App\Services\Inventory;

use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\InventoryItem;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;

/**
 * Every stock change goes through a movement row so there is a full audit trail —
 * a counter is never decremented directly.
 *
 * Lifecycle: reserve at order placement → commit the sale when the order is packed →
 * release the reservation if the order is cancelled or its payment window expires.
 */
class InventoryService
{
    public function for(Product|int $product): InventoryItem
    {
        $productId = $product instanceof Product ? $product->id : $product;

        // Defaults are spelled out so a freshly created row has its counters hydrated
        // rather than left null until the next read.
        return InventoryItem::firstOrCreate(['product_id' => $productId], [
            'current_stock' => 0,
            'reserved_stock' => 0,
            'reorder_threshold' => 0,
            'reorder_qty' => 0,
            'unit_cost' => 0,
        ]);
    }

    public function available(Product|int $product): int
    {
        $prod = $product instanceof Product ? $product : Product::find($product);
        if ($prod?->is_unlimited_stock) {
            return 999999;
        }

        $item = $this->for($product);

        return $item->current_stock - $item->reserved_stock;
    }

    /** @return array<int, int> product_id => available quantity */
    public function availableFor(Collection|array $productIds): array
    {
        $ids = collect($productIds)->map(fn ($id) => $id instanceof Product ? $id->id : (int) $id)->unique();
        $products = Product::whereIn('id', $ids)->get()->keyBy('id');

        $inventoryMap = InventoryItem::whereIn('product_id', $ids)
            ->get()
            ->mapWithKeys(fn (InventoryItem $i) => [$i->product_id => $i->current_stock - $i->reserved_stock])
            ->all();

        $result = [];
        foreach ($ids as $id) {
            $prod = $products->get($id);
            if ($prod?->is_unlimited_stock) {
                $result[$id] = 999999;
            } else {
                $result[$id] = $inventoryMap[$id] ?? 0;
            }
        }

        return $result;
    }

    /**
     * Reserve every product an order needs, atomically. Throws if any line cannot be met,
     * so an order is never half-reserved.
     *
     * @param  array<int, int>  $quantities  product_id => quantity
     */
    public function reserve(Order $order, array $quantities): void
    {
        DB::transaction(function () use ($order, $quantities) {
            $shortages = [];

            foreach ($quantities as $productId => $quantity) {
                $product = Product::find($productId);
                if ($product?->is_unlimited_stock) {
                    continue;
                }

                $item = InventoryItem::where('product_id', $productId)->lockForUpdate()->first()
                    ?? $this->for($productId);

                if (($item->current_stock - $item->reserved_stock) < $quantity) {
                    $shortages[] = [
                        'product' => $product,
                        'requested' => $quantity,
                        'available' => max(0, $item->current_stock - $item->reserved_stock),
                    ];
                }
            }

            if ($shortages !== []) {
                throw new InsufficientStockException($shortages);
            }

            foreach ($quantities as $productId => $quantity) {
                $this->record($productId, StockMovementType::Reservation, $quantity, $order);
            }

            // Only an upfront payment has a window to miss. A cash-on-delivery order is
            // paid when it arrives, so its reservation holds until it ships or is cancelled.
            $order->forceFill([
                'stock_reserved_at' => now(),
                'reservation_expires_at' => $order->payment_method->isPaidUpfront()
                    ? now()->addHours((int) config('naqsha.inventory.reservation_hours', 48))
                    : null,
            ])->save();
        });
    }

    /** Turn an order's reservation into a real stock deduction. */
    public function commitSale(Order $order): void
    {
        if ($order->stock_committed_at !== null || $order->stock_reserved_at === null) {
            return;
        }

        DB::transaction(function () use ($order) {
            foreach ($this->orderQuantities($order) as $productId => $quantity) {
                $this->record($productId, StockMovementType::Sale, $quantity, $order);
            }

            $order->forceFill(['stock_committed_at' => now()])->save();
        });
    }

    /** Give the stock back: release an uncommitted reservation, or return committed goods. */
    public function release(Order $order, ?string $note = null): void
    {
        if ($order->stock_reserved_at === null) {
            return;
        }

        DB::transaction(function () use ($order, $note) {
            $type = $order->stock_committed_at !== null
                ? StockMovementType::Return_
                : StockMovementType::ReservationRelease;

            foreach ($this->orderQuantities($order) as $productId => $quantity) {
                $this->record($productId, $type, $quantity, $order, $note);
            }

            $order->forceFill([
                'stock_reserved_at' => null,
                'reservation_expires_at' => null,
                'stock_committed_at' => null,
            ])->save();
        });
    }

    public function restock(Product|int $product, int $quantity, ?float $unitCost = null, ?string $note = null): StockMovement
    {
        $movement = $this->record($product, StockMovementType::Restock, $quantity, null, $note, $unitCost);

        $item = $this->for($product);
        $item->last_restocked_at = now();
        if ($unitCost !== null) {
            $item->unit_cost = $unitCost;
            Product::whereKey($item->product_id)->update(['cost_price' => $unitCost]);
        }
        $item->save();

        return $movement;
    }

    public function recordDamage(Product|int $product, int $quantity, ?string $note = null): StockMovement
    {
        return $this->record($product, StockMovementType::Damage, $quantity, null, $note);
    }

    /** A signed correction: positive adds stock, negative removes it. */
    public function adjust(Product|int $product, int $delta, ?string $note = null): StockMovement
    {
        return $this->record($product, StockMovementType::Adjustment, $delta, null, $note);
    }

    /**
     * Total quantity of each product an order consumes, with the can quantity already
     * cascaded onto the hospitality items inside it.
     *
     * @return array<int, int>
     */
    public function orderQuantities(Order $order): array
    {
        return $order->items()
            ->get()
            ->groupBy('product_id')
            ->map(fn ($rows) => (int) $rows->sum('quantity'))
            ->all();
    }

    /**
     * Write the movement and move the counters it affects. Quantity is given as a positive
     * amount for every type except `adjustment`, which carries its own sign.
     */
    protected function record(
        Product|int $product,
        StockMovementType $type,
        int $quantity,
        ?Order $order = null,
        ?string $note = null,
        ?float $unitCost = null,
    ): StockMovement {
        $productId = $product instanceof Product ? $product->id : $product;

        return DB::transaction(function () use ($productId, $type, $quantity, $order, $note, $unitCost) {
            $item = InventoryItem::where('product_id', $productId)->lockForUpdate()->first()
                ?? $this->for($productId);

            $signed = $this->signedQuantity($type, $quantity);

            if ($type->affectsOnHand()) {
                $item->current_stock += $signed;
            }

            if ($type->affectsReserved()) {
                $item->reserved_stock = max(0, $item->reserved_stock + $this->reservedDelta($type, abs($quantity)));
            }

            $item->save();

            return StockMovement::create([
                'product_id' => $productId,
                'order_id' => $order?->id,
                'user_id' => Auth::id(),
                'type' => $type,
                'quantity' => $signed,
                'unit_cost' => $unitCost,
                'note' => $note,
            ]);
        });
    }

    protected function signedQuantity(StockMovementType $type, int $quantity): int
    {
        return match ($type) {
            StockMovementType::Adjustment => $quantity,
            StockMovementType::Sale, StockMovementType::Damage, StockMovementType::Reservation => -abs($quantity),
            default => abs($quantity),
        };
    }

    protected function reservedDelta(StockMovementType $type, int $quantity): int
    {
        return match ($type) {
            StockMovementType::Reservation => $quantity,
            StockMovementType::ReservationRelease, StockMovementType::Sale => -$quantity,
            default => 0,
        };
    }
}
