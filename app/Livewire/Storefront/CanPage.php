<?php

namespace App\Livewire\Storefront;

use App\Models\AppSetting;
use App\Models\Product;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Catalog\SetAvailability;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\Cart;
use App\Support\Seo;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

/**
 * Step one: choose the can and how many of it.
 *
 * The can goes into the cart before anything is put inside it, so the filling step knows
 * how many cans it is filling and can hold each item to its minimum order quantity.
 */
#[Layout('components.layouts.app')]
class CanPage extends Component
{
    public Product $can;

    public int $quantity = 1;

    public ?string $notice = null;

    public function mount(string $slug): void
    {
        $this->can = Product::query()
            ->cans()
            ->active()
            ->with(['canSpec', 'media', 'tags'])
            ->where('slug', $slug)
            ->firstOrFail();

        $this->quantity = $this->can->minOrderQty();

        app(AnalyticsRecorder::class)->record('can_viewed', [
            'product_id' => $this->can->id,
            'properties' => ['sets_available' => $this->setCount],
        ]);
    }

    #[Computed]
    public function canItemsEnabled(): bool
    {
        return AppSetting::isCanItemsEnabled();
    }

    #[Computed]
    public function available(): int
    {
        return app(InventoryService::class)->available($this->can);
    }

    /** Shown as a promise of what comes next, not as something to choose here. */
    #[Computed]
    public function setCount(): int
    {
        return app(SetAvailability::class)->availableSetsFor($this->can, $this->quantity)->count();
    }

    #[Computed]
    public function capacity(): int
    {
        return $this->can->maxHospitalityItems();
    }

    #[Computed]
    public function subtotal(): float
    {
        return round((float) $this->can->price * $this->quantity, 2);
    }

    public function incrementQuantity(): void
    {
        if ($this->quantity >= $this->available) {
            $this->notice = __('naqsha.catalog.out_of_stock');

            return;
        }

        $this->quantity++;
        $this->notice = null;
    }

    public function decrementQuantity(): void
    {
        $this->quantity = max($this->can->minOrderQty(), $this->quantity - 1);
        $this->notice = null;
    }

    public function addDirectly(Cart $cart): void
    {
        if ($this->available < $this->quantity) {
            $this->notice = __('naqsha.catalog.out_of_stock');

            return;
        }

        $cart->addCan($this->can, $this->quantity);

        app(AnalyticsRecorder::class)->record('can_selected', [
            'product_id' => $this->can->id,
            'properties' => ['quantity' => $this->quantity, 'direct' => true],
        ]);

        session()->flash('naqsha.flash', __('naqsha.builder.added_to_cart'));

        $this->redirectRoute('storefront.cart', navigate: true);
    }

    public function addToCart(Cart $cart): void
    {
        if ($this->available < $this->quantity) {
            $this->notice = __('naqsha.catalog.out_of_stock');

            return;
        }

        $lineId = $cart->addCan($this->can, $this->quantity);

        app(AnalyticsRecorder::class)->record('can_selected', [
            'product_id' => $this->can->id,
            'properties' => ['quantity' => $this->quantity],
        ]);

        if ($this->canItemsEnabled) {
            $this->redirectRoute('storefront.fill', ['line' => $lineId], navigate: true);
        } else {
            session()->flash('naqsha.flash', __('naqsha.builder.added_to_cart'));
            $this->redirectRoute('storefront.cart', navigate: true);
        }
    }

    public function render()
    {
        $canonicalUrl = route('storefront.can', ['slug' => $this->can->slug]);

        return view('livewire.storefront.can-page')
            ->title($this->can->name)
            ->layoutData(Seo::productLayoutData(
                product: $this->can,
                canonicalUrl: $canonicalUrl,
                inStock: $this->available > 0,
            ));
    }
}
