<?php

namespace App\Livewire\Storefront;

use App\Enums\FragranceGender;
use App\Models\AppSetting;
use App\Models\Category;
use App\Models\Product;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\Cart;
use App\Support\Locale;
use App\Support\Seo;
use Illuminate\Support\Collection;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Attributes\Title;
use Livewire\Attributes\Url;
use Livewire\Component;

#[Layout('components.layouts.app')]
class Home extends Component
{
    #[Url(as: 'category')]
    public ?string $selectedCategory = null;

    #[Url(as: 'for')]
    public ?string $gender = null;

    public ?int $justAddedId = null;

    public function addToCart(int $productId, Cart $cart): void
    {
        $product = Product::query()->active()->find($productId);

        if (! $product) {
            return;
        }

        $available = app(InventoryService::class)->availableFor([$product->id])[$product->id] ?? 0;
        $qty = $product->minOrderQty();

        if ($available < $qty) {
            $this->dispatch('naqsha-toast', message: __('naqsha.catalog.out_of_stock'));

            return;
        }

        // A product with options (a colour, a size) is chosen on its own page, so the order
        // never arrives without the customer's choice.
        if ($product->hasOptions()) {
            $this->redirectRoute('storefront.product', $product->slug, navigate: true);

            return;
        }

        // If product has required custom fields, redirect to product details
        if (! empty($product->custom_fields)) {
            $hasRequired = false;
            foreach ($product->custom_fields as $cfg) {
                if (! empty($cfg['required'])) {
                    $hasRequired = true;
                    break;
                }
            }

            if ($hasRequired) {
                $this->redirectRoute('storefront.product', $product->slug, navigate: true);

                return;
            }
        }

        $cart->addRegular(
            product: $product,
            quantity: $qty,
            customFields: [],
        );

        app(AnalyticsRecorder::class)->record('product_added_to_cart', [
            'product_id' => $product->id,
            'properties' => [
                'quantity' => $qty,
                'source' => 'home_quick_add',
            ],
        ]);

        $this->justAddedId = $product->id;

        $this->dispatch('cart-updated', count: $cart->count());
        $this->dispatch('naqsha-toast', message: __('naqsha.builder.added_to_cart').' — '.$product->name);
    }

    public function filterGender(?string $gender): void
    {
        $this->gender = FragranceGender::tryFrom((string) $gender)?->value;
    }

    /**
     * Only filters that lead somewhere: unisex fragrances count towards both the women's
     * and the men's filter, so either shows as soon as there is something to show.
     *
     * @return list<FragranceGender>
     */
    #[Computed]
    public function genderFilters(): array
    {
        $stocked = Product::query()->regular()->active()->whereNotNull('gender')->distinct()->pluck('gender')
            ->map(fn ($gender) => $gender instanceof FragranceGender ? $gender : FragranceGender::tryFrom((string) $gender))
            ->filter()
            ->all();

        return array_values(array_filter(FragranceGender::cases(), fn (FragranceGender $gender) => match ($gender) {
            FragranceGender::Unisex => in_array(FragranceGender::Unisex, $stocked, true),
            default => in_array($gender, $stocked, true) || in_array(FragranceGender::Unisex, $stocked, true),
        }));
    }

    #[Computed]
    public function hasRegularProducts(): bool
    {
        return Product::query()->regular()->active()->exists();
    }

    public function selectCategory(?string $slug): void
    {
        $this->selectedCategory = $this->selectedCategory === $slug ? null : $slug;
    }

    #[Computed]
    public function categories(): Collection
    {
        return Category::query()
            ->active()
            ->root()
            ->with(['children' => fn ($q) => $q->active()->orderBy('sort_order'), 'media'])
            ->orderBy('sort_order')
            ->get();
    }

    #[Computed]
    public function currentCategory(): ?Category
    {
        if (! $this->selectedCategory) {
            return null;
        }

        return Category::where('slug', $this->selectedCategory)->first();
    }

    #[Computed]
    public function cansEnabled(): bool
    {
        return AppSetting::isCansEnabled();
    }

    #[Computed]
    public function cans(): Collection
    {
        if (! $this->cansEnabled) {
            return collect();
        }

        $query = Product::query()
            ->cans()
            ->active()
            ->with(['canSpec', 'inventory', 'media', 'tags', 'categories'])
            ->orderBy('sort_order');

        if ($this->selectedCategory) {
            $query->inCategory($this->selectedCategory);
        }

        return $query->get();
    }

    #[Computed]
    public function regularProducts(): Collection
    {
        $query = Product::query()
            ->regular()
            ->active()
            ->with(['inventory', 'media', 'tags', 'categories'])
            ->orderBy('sort_order');

        if ($this->selectedCategory) {
            $query->inCategory($this->selectedCategory);
        }

        if ($gender = FragranceGender::tryFrom((string) $this->gender)) {
            $query->forGender($gender);
        }

        return $query->get();
    }

    #[Computed]
    public function canItemsEnabled(): bool
    {
        // Can fillings only make sense while cans are being sold at all.
        return $this->cansEnabled && AppSetting::isCanItemsEnabled();
    }

    #[Computed]
    public function items(): Collection
    {
        if (! $this->canItemsEnabled) {
            return collect();
        }

        return Product::query()
            ->hospitalityItems()
            ->active()
            ->with(['inventory', 'media'])
            ->orderBy('sort_order')
            ->limit(8)
            ->get();
    }

    #[Computed]
    public function availability(): array
    {
        return app(InventoryService::class)->availableFor(
            $this->cans->pluck('id')
                ->merge($this->regularProducts->pluck('id'))
                ->merge($this->items->pluck('id'))
        );
    }

    #[Title('')]
    public function render()
    {
        $canonicalParams = array_filter([
            'category' => $this->selectedCategory,
            'for' => $this->gender,
        ]);

        return view('livewire.storefront.home', [
            'brand' => Locale::brand(),
        ])->layoutData([
            'canonicalUrl' => route('storefront.home', $canonicalParams),
            'jsonLd' => Seo::storeSchemas(),
        ]);
    }
}
