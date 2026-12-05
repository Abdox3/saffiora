<?php

namespace App\Services\Orders;

use App\Enums\SelectionSource;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Models\User;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Session;
use Illuminate\Support\Str;

/**
 * Session-backed cart. Only identifiers and quantities are stored; prices and names are
 * always read back from the catalogue so a stale session can never lock in an old price.
 */
class Cart
{
    public const SESSION_KEY = 'naqsha.cart';

    /** @var Collection<int, CartLine>|null */
    protected ?Collection $hydrated = null;

    /** @return Collection<int, CartLine> */
    public function lines(): Collection
    {
        if ($this->hydrated !== null) {
            return $this->hydrated;
        }

        $raw = collect(Session::get(self::SESSION_KEY, []));

        if ($raw->isEmpty()) {
            return $this->hydrated = collect();
        }

        $productIds = $raw->flatMap(fn (array $line) => array_merge(
            [$line['product_id'] ?? $line['can_product_id']],
            collect($line['items'] ?? [])->pluck('product_id')->all(),
        ))->unique();

        $products = Product::whereIn('id', $productIds)->with('canSpec')->get()->keyBy('id');
        $sets = RecommendationSet::whereIn('id', $raw->pluck('recommendation_set_id')->filter()->unique())
            ->get()->keyBy('id');

        return $this->hydrated = $raw
            ->map(function (array $line, string $id) use ($products, $sets): ?CartLine {
                $can = $products->get($line['product_id'] ?? $line['can_product_id']);

                if (! $can || ! $can->is_active) {
                    return null;
                }

                $items = collect($line['items'] ?? [])
                    ->map(fn (array $row) => [
                        'product' => $products->get($row['product_id']),
                        'quantity' => (int) $row['quantity'],
                    ])
                    ->filter(fn (array $row) => $row['product'] !== null && $row['product']->is_active)
                    ->values();

                return new CartLine(
                    id: $id,
                    can: $can,
                    quantity: (int) $line['quantity'],
                    items: $items,
                    source: SelectionSource::tryFrom($line['source'] ?? '') ?? SelectionSource::Custom,
                    set: (! empty($line['recommendation_set_id'])) ? $sets->get($line['recommendation_set_id']) : null,
                    customFields: (array) ($line['custom_fields'] ?? []),
                );
            })
            ->filter()
            ->values();
    }

    public function line(string $lineId): ?CartLine
    {
        return $this->lines()->firstWhere('id', $lineId);
    }

    /**
     * Put a can in the cart before it has been filled.
     *
     * The can and its quantity are committed first; the contents are chosen afterwards,
     * which is what lets the item picker price minimums against a known can count.
     */
    public function addCan(Product $can, int $quantity): string
    {
        return $this->add($can, $quantity, [], SelectionSource::Custom);
    }

    /**
     * Add a regular product directly to the cart with optional custom fields.
     */
    public function addRegular(Product $product, int $quantity, array $customFields = []): string
    {
        $lineId = (string) Str::uuid();

        $raw = Session::get(self::SESSION_KEY, []);
        $raw[$lineId] = [
            'can_product_id' => $product->id,
            'product_id' => $product->id,
            'quantity' => max($product->minOrderQty(), $quantity),
            'source' => SelectionSource::Custom->value,
            'items' => [],
            'custom_fields' => $customFields,
        ];

        $this->persist($raw);

        return $lineId;
    }

    /**
     * Replace what is inside an existing can line.
     *
     * @param  array<int, array{product_id: int, quantity: int}>  $items
     */
    public function setContents(string $lineId, array $items, SelectionSource $source, ?RecommendationSet $set = null): void
    {
        $raw = Session::get(self::SESSION_KEY, []);

        if (! isset($raw[$lineId])) {
            return;
        }

        $raw[$lineId]['items'] = array_values($items);
        $raw[$lineId]['source'] = $source->value;
        $raw[$lineId]['recommendation_set_id'] = $set?->id;

        $this->persist($raw);
    }

    /** @param  array<int, array{product_id: int, quantity: int}>  $items */
    public function add(Product $can, int $quantity, array $items, SelectionSource $source, ?RecommendationSet $set = null, array $customFields = []): string
    {
        $lineId = (string) Str::uuid();

        $raw = Session::get(self::SESSION_KEY, []);
        $raw[$lineId] = [
            'can_product_id' => $can->id,
            'product_id' => $can->id,
            'quantity' => max($can->minOrderQty(), $quantity),
            'recommendation_set_id' => $set?->id,
            'source' => $source->value,
            'items' => array_values($items),
            'custom_fields' => $customFields,
        ];

        $this->persist($raw);

        return $lineId;
    }

    public function updateQuantity(string $lineId, int $quantity): void
    {
        $raw = Session::get(self::SESSION_KEY, []);

        if (! isset($raw[$lineId])) {
            return;
        }

        if ($quantity < 1) {
            unset($raw[$lineId]);
        } else {
            $minimum = Product::find($raw[$lineId]['can_product_id'])?->minOrderQty() ?? 1;
            $raw[$lineId]['quantity'] = max($minimum, $quantity);
        }

        $this->persist($raw);
    }

    public function remove(string $lineId): void
    {
        $raw = Session::get(self::SESSION_KEY, []);
        unset($raw[$lineId]);
        $this->persist($raw);
    }

    public function clear(): void
    {
        $this->persist([]);
    }

    public function isEmpty(): bool
    {
        return $this->lines()->isEmpty();
    }

    public function count(): int
    {
        return $this->lines()->sum(fn (CartLine $line) => $line->quantity);
    }

    public function subtotal(): float
    {
        return round($this->lines()->sum(fn (CartLine $line) => $line->subtotal()), 2);
    }

    public function discountTotal(): float
    {
        return round($this->lines()->sum(fn (CartLine $line) => $line->discount()), 2);
    }

    public function total(): float
    {
        return round($this->subtotal() - $this->discountTotal(), 2);
    }

    /** @return array<int, int> product_id => total pieces needed */
    public function productQuantities(): array
    {
        $totals = [];

        foreach ($this->lines() as $line) {
            foreach ($line->productQuantities() as $productId => $quantity) {
                $totals[$productId] = ($totals[$productId] ?? 0) + $quantity;
            }
        }

        return $totals;
    }

    public function getRaw(): array
    {
        return Session::get(self::SESSION_KEY, []);
    }

    public function restoreRaw(array $raw): void
    {
        $this->persist($raw);
    }

    /**
     * Merge or sync session cart with a user's database cart upon login.
     */
    public function syncWithUser(User $user): void
    {
        $sessionRaw = $this->getRaw();
        $dbCart = $user->cart;

        if (empty($sessionRaw) && $dbCart && ! empty($dbCart->items_payload)) {
            // User had a saved cart and current session is empty: restore from DB
            $this->persist($dbCart->items_payload);
        } elseif (! empty($sessionRaw)) {
            // Merge session with DB: add any lines from DB not present in session
            $payload = $sessionRaw;
            if ($dbCart && is_array($dbCart->items_payload)) {
                foreach ($dbCart->items_payload as $key => $line) {
                    if (! isset($payload[$key])) {
                        $payload[$key] = $line;
                    }
                }
            }
            $this->persist($payload);
            $user->cart()->updateOrCreate([], [
                'items_payload' => $payload,
                'last_active_at' => now(),
            ]);
        }
    }

    protected function persist(array $raw): void
    {
        Session::put(self::SESSION_KEY, $raw);
        $this->hydrated = null;

        if (auth()->check()) {
            auth()->user()->cart()->updateOrCreate([], [
                'items_payload' => $raw,
                'last_active_at' => now(),
            ]);
        }
    }
}
