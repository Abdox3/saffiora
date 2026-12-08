<?php

namespace App\Livewire\Storefront;

use App\Enums\SelectionSource;
use App\Models\Product;
use App\Models\RecommendationSet;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Catalog\SetAvailability;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\Cart;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Step two: fill a can that is already in the cart.
 *
 * The curated sets and the free item picker sit on one screen rather than behind separate
 * steps, because they are two ways of answering the same question and a customer should be
 * able to move between them without going back. Every change is written to the cart as it
 * happens, so leaving the page never loses the work.
 */
#[Layout('components.layouts.app')]
class CanFiller extends Component
{
    public string $line;

    public Product $can;

    public int $quantity = 1;

    public ?int $selectedSetId = null;

    /** @var array<int, int> product_id => pieces per single can */
    public array $selected = [];

    /** The set's composition as applied, so later edits register as a customization. */
    public array $setSnapshot = [];

    public ?string $notice = null;

    public function mount(string $line): void
    {
        $cartLine = app(Cart::class)->line($line);

        abort_if($cartLine === null, 404);

        $this->line = $cartLine->id;
        $this->can = $cartLine->can->loadMissing(['canSpec', 'media']);
        $this->quantity = $cartLine->quantity;
        $this->selectedSetId = $cartLine->set?->id;

        foreach ($cartLine->items as $row) {
            $this->selected[$row['product']->id] = $row['quantity'];
        }

        // Re-opening a line that was filled from a set keeps its acceptance intact.
        if ($cartLine->source === SelectionSource::SetAccepted) {
            $this->setSnapshot = $this->selected;
        }

        app(AnalyticsRecorder::class)->record('items_step_viewed', [
            'product_id' => $this->can->id,
            'properties' => ['sets_available' => $this->sets->count()],
        ]);
    }

    #[Computed]
    public function sets(): Collection
    {
        return app(SetAvailability::class)->availableSetsFor($this->can, $this->quantity);
    }

    #[Computed]
    public function items(): Collection
    {
        return Product::query()
            ->hospitalityItems()
            ->active()
            ->with(['media'])
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function availability(): array
    {
        return app(InventoryService::class)->availableFor(
            $this->items->pluck('id')->push($this->can->id)
        );
    }

    #[Computed]
    public function capacity(): int
    {
        return $this->can->maxHospitalityItems();
    }

    #[Computed]
    public function usedCapacity(): int
    {
        return array_sum($this->selected);
    }

    #[Computed]
    public function remainingCapacity(): int
    {
        return max(0, $this->capacity - $this->usedCapacity);
    }

    #[Computed]
    public function selectedSet(): ?RecommendationSet
    {
        return $this->selectedSetId
            ? $this->sets->firstWhere('id', $this->selectedSetId)
            : null;
    }

    /** Accepted as-is, adjusted after accepting, or never based on a set at all. */
    #[Computed]
    public function source(): SelectionSource
    {
        if ($this->selectedSetId === null) {
            return SelectionSource::Custom;
        }

        return $this->selected == $this->setSnapshot
            ? SelectionSource::SetAccepted
            : SelectionSource::SetCustomized;
    }

    #[Computed]
    public function subtotal(): float
    {
        $items = collect($this->selected)->sum(
            fn (int $qty, int $productId) => (float) ($this->items->firstWhere('id', $productId)?->price ?? 0) * $qty
        );

        return round(((float) $this->can->price + $items) * $this->quantity, 2);
    }

    #[Computed]
    public function discount(): float
    {
        if ($this->source !== SelectionSource::SetAccepted || $this->selectedSet === null) {
            return 0.0;
        }

        return round($this->subtotal * ((float) $this->selectedSet->discount_percent / 100), 2);
    }

    #[Computed]
    public function total(): float
    {
        return round($this->subtotal - $this->discount, 2);
    }

    /** Whether a set's composition is exactly what is in the can right now. */
    public function isSetApplied(int $setId): bool
    {
        return $this->selectedSetId === $setId && $this->source === SelectionSource::SetAccepted;
    }

    public function applySet(int $setId): void
    {
        $set = $this->sets->firstWhere('id', $setId);

        if (! $set) {
            $this->notice = __('naqsha.builder.set_unavailable');

            return;
        }

        $composition = [];

        foreach ($set->items as $item) {
            $composition[$item->hospitality_item_product_id] =
                ($composition[$item->hospitality_item_product_id] ?? 0) + $item->quantity;
        }

        $this->selectedSetId = $set->id;
        $this->selected = $composition;
        $this->setSnapshot = $composition;
        $this->notice = null;

        app(AnalyticsRecorder::class)->record('set_accepted', [
            'product_id' => $this->can->id,
            'recommendation_set_id' => $set->id,
        ]);

        $this->save();
    }

    /** Empty the can without leaving the screen, so the picker can be used from scratch. */
    public function clearSelection(): void
    {
        $this->selected = [];
        $this->setSnapshot = [];
        $this->selectedSetId = null;
        $this->notice = null;

        $this->save();
    }

    public function addItem(int $productId): void
    {
        $item = $this->items->firstWhere('id', $productId);

        if (! $item) {
            return;
        }

        $current = $this->selected[$productId] ?? 0;
        // A first add lands on the product's minimum; later taps add one piece at a time.
        $increment = $current > 0 ? 1 : $this->minimumPerCan($item);

        if ($increment > $this->remainingCapacity) {
            $this->notice = $this->remainingCapacity === 0
                ? __('naqsha.builder.can_full')
                : __('naqsha.catalog.min_order', ['count' => $item->minOrderQty()]);

            return;
        }

        if (($this->availability[$productId] ?? 0) < ($current + $increment) * $this->quantity) {
            $this->notice = __('naqsha.catalog.out_of_stock');

            return;
        }

        $this->selected[$productId] = $current + $increment;
        $this->notice = $increment > 1
            ? __('naqsha.catalog.min_order_applied', ['count' => $item->minOrderQty()])
            : null;

        app(AnalyticsRecorder::class)->record('item_added', [
            'product_id' => $productId,
            'properties' => ['can_id' => $this->can->id],
        ]);

        $this->save();
    }

    public function removeItem(int $productId): void
    {
        $item = $this->items->firstWhere('id', $productId);
        $current = $this->selected[$productId] ?? 0;

        if ($current === 0 || ! $item) {
            return;
        }

        // Dropping below the minimum is not a valid state, so the last step removes it outright.
        $next = $current - 1;
        $this->selected[$productId] = $next;

        if ($next < $this->minimumPerCan($item)) {
            unset($this->selected[$productId]);
        }

        $this->notice = null;

        app(AnalyticsRecorder::class)->record('item_removed', [
            'product_id' => $productId,
            'properties' => ['can_id' => $this->can->id],
        ]);

        $this->save();
    }

    public function incrementQuantity(): void
    {
        if (($this->availability[$this->can->id] ?? 0) < $this->quantity + 1) {
            $this->notice = __('naqsha.catalog.out_of_stock');

            return;
        }

        $this->quantity++;
        $this->enforceMinimums();
        $this->save();
    }

    public function decrementQuantity(): void
    {
        $this->quantity = max($this->can->minOrderQty(), $this->quantity - 1);
        $this->enforceMinimums();
        $this->save();
    }

    public function done(): void
    {
        $this->save();

        app(AnalyticsRecorder::class)->record('items_selected', [
            'product_id' => $this->can->id,
            'recommendation_set_id' => $this->selectedSetId,
            'properties' => [
                'source' => $this->source->value,
                'items' => $this->usedCapacity,
                'quantity' => $this->quantity,
            ],
        ]);

        session()->flash('naqsha.flash', __('naqsha.builder.added_to_cart'));

        $this->redirectRoute('storefront.cart', navigate: true);
    }

    public function removeLine(Cart $cart): void
    {
        $cart->remove($this->line);

        $this->redirectRoute('storefront.home', navigate: true);
    }

    /** Write the current state straight through to the cart, so nothing is held hostage. */
    protected function save(): void
    {
        $cart = app(Cart::class);

        $cart->updateQuantity($this->line, $this->quantity);
        $cart->setContents(
            $this->line,
            collect($this->selected)
                ->map(fn (int $qty, int $productId) => ['product_id' => $productId, 'quantity' => $qty])
                ->values()
                ->all(),
            $this->source,
            $this->selectedSet,
        );
    }

    /** Minimum pieces per can so the order as a whole meets the product's minimum. */
    protected function minimumPerCan(Product $item): int
    {
        return max(1, (int) ceil($item->minOrderQty() / max(1, $this->quantity)));
    }

    /** After a can-quantity change, drop any item that no longer fits or no longer qualifies. */
    protected function enforceMinimums(): void
    {
        foreach ($this->selected as $productId => $perCan) {
            $item = $this->items->firstWhere('id', $productId);

            if (! $item) {
                unset($this->selected[$productId]);

                continue;
            }

            $minimum = $this->minimumPerCan($item);

            if ($perCan < $minimum) {
                $this->selected[$productId] = min($minimum, $perCan + $this->remainingCapacity);
            }

            if (($this->availability[$productId] ?? 0) < $this->selected[$productId] * $this->quantity) {
                unset($this->selected[$productId]);
                $this->notice = __('naqsha.checkout.stock_conflict');
            }
        }
    }

    public function render()
    {
        return view('livewire.storefront.can-filler')->layoutData([
            'robots' => 'noindex, nofollow',
        ]);
    }
}
