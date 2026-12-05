<?php

namespace App\Services\Orders;

use App\Enums\SelectionSource;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Services\Inventory\InventoryService;
use Illuminate\Support\Collection;
use Illuminate\Validation\ValidationException;

/**
 * Rebuilds a can line from an untrusted client payload. Prices, capacity limits and minimum
 * order quantities are all re-derived from the catalogue, so a tampered request cannot buy
 * an overfilled can or set its own price.
 */
class LineAssembler
{
    public function __construct(protected InventoryService $inventory) {}

    /**
     * @param  array<int, array>  $payload
     * @return Collection<int, CartLine>
     *
     * @throws ValidationException
     */
    public function assembleMany(array $payload): Collection
    {
        return collect($payload)->values()->map(
            fn (array $line, int $index) => $this->assemble($line, $index)
        );
    }

    /** @throws ValidationException */
    public function assemble(array $payload, int $index = 0): CartLine
    {
        $field = "lines.{$index}";
        $productId = $payload['product_id'] ?? $payload['can_product_id'] ?? null;

        $product = Product::query()
            ->active()
            ->with('canSpec')
            ->find($productId);

        if (! $product) {
            throw ValidationException::withMessages([
                "{$field}.product_id" => __('naqsha.common.empty'),
            ]);
        }

        $quantity = max($product->minOrderQty(), (int) ($payload['quantity'] ?? 1));
        $customFields = (array) ($payload['custom_fields'] ?? []);

        // Regular product flow
        if ($product->isRegular()) {
            if (! empty($product->custom_fields)) {
                foreach ($product->custom_fields as $cfg) {
                    if (! empty($cfg['required']) && empty($customFields[$cfg['key']])) {
                        $label = $cfg['label_ar'] ?? $cfg['label_en'] ?? $cfg['key'];
                        throw ValidationException::withMessages([
                            "{$field}.custom_fields.{$cfg['key']}" => "الحقل {$label} مطلوب",
                        ]);
                    }
                }
            }

            $this->assertAvailable($product, $quantity, collect(), $field);

            return new CartLine(
                id: 'api-'.$index,
                can: $product,
                quantity: $quantity,
                items: collect(),
                source: SelectionSource::Custom,
                set: null,
                customFields: $customFields,
            );
        }

        // Can product flow
        $capacity = $product->maxHospitalityItems();

        $rows = collect($payload['items'] ?? [])
            ->map(fn (array $row) => [
                'product_id' => (int) ($row['product_id'] ?? 0),
                'quantity' => max(1, (int) ($row['quantity'] ?? 1)),
            ])
            ->groupBy('product_id')
            ->map(fn (Collection $group) => [
                'product_id' => $group->first()['product_id'],
                'quantity' => (int) $group->sum('quantity'),
            ])
            ->values();

        if ($rows->sum('quantity') > $capacity) {
            throw ValidationException::withMessages([
                "{$field}.items" => __('naqsha.builder.items_selected', [
                    'selected' => $rows->sum('quantity'),
                    'max' => $capacity,
                ]),
            ]);
        }

        $items = collect();

        if ($rows->isNotEmpty()) {
            $hospitalityProducts = Product::query()
                ->hospitalityItems()
                ->active()
                ->whereIn('id', $rows->pluck('product_id'))
                ->get()
                ->keyBy('id');

            $items = $rows->map(function (array $row) use ($hospitalityProducts, $field, $quantity) {
                $itemProduct = $hospitalityProducts->get($row['product_id']);

                if (! $itemProduct) {
                    throw ValidationException::withMessages([
                        "{$field}.items" => __('naqsha.catalog.out_of_stock'),
                    ]);
                }

                if ($itemProduct->minOrderQty() > $row['quantity'] * $quantity) {
                    throw ValidationException::withMessages([
                        "{$field}.items" => __('naqsha.catalog.min_order', ['count' => $itemProduct->minOrderQty()]),
                    ]);
                }

                return ['product' => $itemProduct, 'quantity' => $row['quantity']];
            });
        }

        $set = null;
        $source = SelectionSource::Custom;

        if (! empty($payload['recommendation_set_id'])) {
            $set = RecommendationSet::query()
                ->active()
                ->where('can_product_id', $product->id)
                ->with('items')
                ->find($payload['recommendation_set_id']);

            if ($set && $items->isNotEmpty()) {
                // The discount belongs to the set as designed, so acceptance is recomputed
                // from what was actually ordered rather than taken from the client.
                $source = $this->matchesSet($set, $items)
                    ? SelectionSource::SetAccepted
                    : SelectionSource::SetCustomized;
            }
        }

        $this->assertAvailable($product, $quantity, $items, $field);

        return new CartLine(
            id: 'api-'.$index,
            can: $product,
            quantity: $quantity,
            items: $items,
            source: $source,
            set: $set,
            customFields: $customFields,
        );
    }

    protected function matchesSet(RecommendationSet $set, Collection $items): bool
    {
        $expected = $set->items
            ->groupBy('hospitality_item_product_id')
            ->map(fn (Collection $group) => (int) $group->sum('quantity'))
            ->sortKeys()
            ->all();

        $actual = $items
            ->mapWithKeys(fn (array $row) => [$row['product']->id => $row['quantity']])
            ->sortKeys()
            ->all();

        return $expected === $actual;
    }

    /** @throws ValidationException */
    protected function assertAvailable(Product $can, int $quantity, Collection $items, string $field): void
    {
        $needed = [$can->id => $quantity];

        foreach ($items as $row) {
            $id = $row['product']->id;
            $needed[$id] = ($needed[$id] ?? 0) + $row['quantity'] * $quantity;
        }

        $available = $this->inventory->availableFor(array_keys($needed));

        foreach ($needed as $productId => $amount) {
            if (($available[$productId] ?? 0) < $amount) {
                throw ValidationException::withMessages([
                    $field => __('naqsha.checkout.stock_conflict'),
                ]);
            }
        }
    }
}
