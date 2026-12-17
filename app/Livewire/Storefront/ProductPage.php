<?php

namespace App\Livewire\Storefront;

use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Product;
use App\Models\Review;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Inventory\InventoryService;
use App\Services\Orders\Cart;
use App\Support\Locale;
use App\Support\Seo;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class ProductPage extends Component
{
    public Product $product;

    public int $quantity = 1;

    public array $customValues = [];

    public array $selectedOptions = [];

    public ?string $notice = null;

    public int $reviewRating = 5;

    public string $reviewComment = '';

    public ?string $orderNumber = null;

    public ?string $reviewSuccess = null;

    public ?string $reviewError = null;

    public function mount(string $slug): void
    {
        $this->product = Product::query()
            ->regular()
            ->active()
            ->with(['media', 'inventory', 'tags', 'approvedReviews.order', 'approvedReviews.user'])
            ->where('slug', $slug)
            ->firstOrFail();

        $this->quantity = $this->product->minOrderQty();

        $this->orderNumber = request()->string('order')->toString() ?: null;
        if (request()->has('rating')) {
            $r = request()->integer('rating');
            if ($r >= 1 && $r <= 5) {
                $this->reviewRating = $r;
            }
        }

        if (! empty($this->product->custom_fields)) {
            foreach ($this->product->custom_fields as $field) {
                $this->customValues[$field['key']] = '';
            }
        }

        // Options are tracked by position, not label: labels can hold quotes or dots that
        // would break a Livewire property path, and positions survive a language switch.
        foreach ($this->product->optionGroups() as $optionIndex => $option) {
            $this->selectedOptions[$optionIndex] = 0;
        }

        app(AnalyticsRecorder::class)->record('product_viewed', [
            'product_id' => $this->product->id,
        ]);
    }

    #[Computed]
    public function canReview(): bool
    {
        return $this->eligibleOrder !== null;
    }

    #[Computed]
    public function eligibleOrder(): ?Order
    {
        $query = Order::query()
            ->whereIn('status', [OrderStatus::Completed, OrderStatus::Delivered])
            ->whereHas('items', fn ($q) => $q->where('product_id', $this->product->id));

        if ($this->orderNumber) {
            $order = (clone $query)->where('order_number', $this->orderNumber)->first();
            if ($order && ! $this->hasReviewed($order)) {
                return $order;
            }
        }

        if (auth()->check()) {
            $orders = (clone $query)->where('user_id', auth()->id())->get();
            foreach ($orders as $order) {
                if (! $this->hasReviewed($order)) {
                    return $order;
                }
            }
        }

        return null;
    }

    protected function hasReviewed(Order $order): bool
    {
        return Review::query()
            ->where('order_id', $order->id)
            ->where('product_id', $this->product->id)
            ->exists();
    }

    public function submitReview(): void
    {
        $this->reviewSuccess = null;
        $this->reviewError = null;

        $order = $this->eligibleOrder;
        if (! $order) {
            $this->reviewError = __('naqsha.reviews.only_completed_purchasers');

            return;
        }

        if ($this->hasReviewed($order)) {
            $this->reviewError = __('naqsha.reviews.already_reviewed');

            return;
        }

        Review::create([
            'order_id' => $order->id,
            'product_id' => $this->product->id,
            'user_id' => $order->user_id ?: auth()->id(),
            'customer_name' => auth()->user()?->name ?: $order->customer_name,
            'customer_email' => auth()->user()?->email ?: $order->customerEmail(),
            'rating' => max(1, min(5, $this->reviewRating)),
            'comment' => trim($this->reviewComment) ?: null,
            'is_approved' => true,
        ]);

        $this->reviewSuccess = __('naqsha.reviews.success');
        $this->reviewComment = '';
        $this->product->unsetRelation('approvedReviews');
    }

    #[Computed]
    public function available(): int
    {
        return app(InventoryService::class)->available($this->product);
    }

    public function selectOption(int $optionIndex, int $valueIndex): void
    {
        $option = $this->product->optionGroups()[$optionIndex] ?? null;

        if ($option !== null && isset($option['values'][$valueIndex])) {
            $this->selectedOptions[$optionIndex] = $valueIndex;
        }
    }

    /**
     * The chosen options as the cart stores them: option label => value label, in the
     * current language.
     *
     * @return array<string, string>
     */
    #[Computed]
    public function chosenOptions(): array
    {
        $chosen = [];

        foreach ($this->product->optionGroups() as $optionIndex => $option) {
            $value = $option['values'][(int) ($this->selectedOptions[$optionIndex] ?? 0)] ?? $option['values'][0];
            $chosen[Locale::pick($option['name_ar'], $option['name_en'])] = Locale::pick($value['value_ar'], $value['value_en']);
        }

        return $chosen;
    }

    #[Computed]
    public function unitPrice(): float
    {
        return $this->product->unitPriceWithOptions($this->chosenOptions);
    }

    #[Computed]
    public function subtotal(): float
    {
        return round($this->unitPrice * $this->quantity, 2);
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
        $this->quantity = max($this->product->minOrderQty(), $this->quantity - 1);
        $this->notice = null;
    }

    public function addToCart(Cart $cart): void
    {
        if ($this->available < $this->quantity) {
            $this->notice = __('naqsha.catalog.out_of_stock');

            return;
        }

        // Validate custom fields
        if (! empty($this->product->custom_fields)) {
            foreach ($this->product->custom_fields as $cfg) {
                if (! empty($cfg['required']) && empty(trim((string) ($this->customValues[$cfg['key']] ?? '')))) {
                    $label = Locale::pick($cfg['label_ar'] ?? '', $cfg['label_en'] ?? '') ?: $cfg['key'];
                    $this->notice = __('naqsha.catalog.field_required', ['field' => $label]);

                    return;
                }
            }
        }

        $allCustomFields = array_merge(
            $this->chosenOptions,
            array_filter($this->customValues, fn ($v) => $v !== null && $v !== '')
        );

        $lineId = $cart->addRegular(
            product: $this->product,
            quantity: $this->quantity,
            customFields: $allCustomFields,
        );

        app(AnalyticsRecorder::class)->record('product_added_to_cart', [
            'product_id' => $this->product->id,
            'properties' => [
                'quantity' => $this->quantity,
                'custom_fields' => $allCustomFields,
            ],
        ]);

        session()->flash('naqsha.flash', __('naqsha.builder.added_to_cart'));

        $this->redirectRoute('storefront.cart', navigate: true);
    }

    public function render()
    {
        $canonicalUrl = route('storefront.product', ['slug' => $this->product->slug]);

        return view('livewire.storefront.product-page')
            ->title($this->product->name)
            ->layoutData(Seo::productLayoutData(
                product: $this->product,
                canonicalUrl: $canonicalUrl,
                inStock: $this->available > 0,
            ));
    }
}
