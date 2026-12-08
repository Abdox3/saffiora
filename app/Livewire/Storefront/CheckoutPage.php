<?php

namespace App\Livewire\Storefront;

use App\Enums\FulfillmentType;
use App\Enums\PaymentMethod;
use App\Exceptions\InsufficientStockException;
use App\Models\DeliveryZone;
use App\Services\Analytics\AnalyticsRecorder;
use App\Services\Orders\Cart;
use App\Services\Orders\CartLine;
use App\Services\Orders\OrderPlacementService;
use App\Support\OrderAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\Rule;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;

#[Layout('components.layouts.app')]
class CheckoutPage extends Component
{
    public string $fulfillment_type = FulfillmentType::Delivery->value;

    public string $customer_name = '';

    public string $customer_email = '';

    public string $customer_phone = '';

    public string $customer_alt_phone = '';

    public ?int $delivery_zone_id = null;

    public string $address_line = '';

    public ?float $latitude = null;

    public ?float $longitude = null;

    public string $notes = '';

    public string $payment_method = PaymentMethod::CashOnDelivery->value;

    public string $payment_reference = '';

    public ?string $error = null;

    public function mount(): void
    {
        if (app(Cart::class)->isEmpty()) {
            $this->redirectRoute('storefront.cart', navigate: true);

            return;
        }

        $this->delivery_zone_id = $this->zones->first()?->id;

        if (auth()->check()) {
            $user = auth()->user();
            $this->customer_name = $user->name ?? '';
            $this->customer_email = $user->email ?? '';
        }

        app(AnalyticsRecorder::class)->record('checkout_started', [
            'properties' => ['total' => app(Cart::class)->total()],
        ]);
    }

    #[Computed]
    public function isPickup(): bool
    {
        return $this->fulfillment_type === FulfillmentType::Pickup->value;
    }

    #[Computed]
    public function zones(): Collection
    {
        return DeliveryZone::active()->orderBy('sort_order')->get();
    }

    #[Computed]
    public function deliveryFee(): float
    {
        if ($this->isPickup) {
            return 0.0;
        }

        return (float) ($this->zones->firstWhere('id', $this->delivery_zone_id)?->base_fee ?? 0);
    }

    /**
     * Cans in the cart with nothing inside them.
     *
     * An empty can is a real product at a real price, so this does not block checkout —
     * but ordering one by accident would confuse both the customer and whoever packs it.
     *
     * @return Collection<int, CartLine>
     */
    #[Computed]
    public function unfilledLines(): Collection
    {
        return app(Cart::class)->lines()->filter(fn ($line) => $line->isEmpty())->values();
    }

    #[Computed]
    public function total(): float
    {
        return round(app(Cart::class)->total() + $this->deliveryFee, 2);
    }

    public function setCoordinates(?float $lat, ?float $lng): void
    {
        $this->latitude = $lat;
        $this->longitude = $lng;
    }

    protected function rules(): array
    {
        $isDelivery = ! $this->isPickup;

        return [
            'fulfillment_type' => ['required', Rule::enum(FulfillmentType::class)],
            'customer_name' => ['required', 'string', 'min:3', 'max:120'],
            'customer_email' => ['nullable', 'email', 'max:190'],
            // Syrian mobile numbers, with or without the country code.
            'customer_phone' => ['required', 'string', 'regex:/^(\+?963|0)?9\d{8}$/'],
            'customer_alt_phone' => ['nullable', 'string', 'regex:/^(\+?963|0)?9\d{8}$/'],
            'delivery_zone_id' => [
                Rule::requiredIf($isDelivery),
                'nullable',
                Rule::exists('delivery_zones', 'id')->where('is_active', true),
            ],
            'address_line' => [
                Rule::requiredIf($isDelivery),
                'nullable',
                'string',
                'min:5',
                'max:500',
            ],
            'latitude' => ['nullable', 'numeric', 'between:-90,90'],
            'longitude' => ['nullable', 'numeric', 'between:-180,180'],
            'notes' => ['nullable', 'string', 'max:1000'],
            'payment_method' => ['required', Rule::in(array_map(fn (PaymentMethod $m) => $m->value, PaymentMethod::available()))],
            'payment_reference' => [
                Rule::requiredIf(fn () => $this->payment_method === PaymentMethod::ShamCash->value),
                'nullable', 'string', 'max:120',
            ],
        ];
    }

    protected function validationAttributes(): array
    {
        return [
            'fulfillment_type' => __('naqsha.fulfillment.type'),
            'customer_name' => __('naqsha.checkout.name'),
            'customer_phone' => __('naqsha.checkout.phone'),
            'customer_alt_phone' => __('naqsha.checkout.alt_phone'),
            'delivery_zone_id' => __('naqsha.checkout.zone'),
            'address_line' => __('naqsha.checkout.address'),
            'notes' => __('naqsha.checkout.notes'),
            'payment_method' => __('naqsha.checkout.payment'),
            'payment_reference' => __('naqsha.checkout.payment_reference'),
        ];
    }

    public function placeOrder(Cart $cart, OrderPlacementService $placement): void
    {
        $this->error = null;

        if ($cart->isEmpty()) {
            $this->redirectRoute('storefront.cart', navigate: true);

            return;
        }

        // There is no payment gateway gating checkout, so throttle per session and IP.
        $throttleKey = 'checkout:'.session()->getId().'|'.request()->ip();

        if (RateLimiter::tooManyAttempts($throttleKey, config('naqsha.checkout.rate_limit_per_hour', 5))) {
            $this->error = __('naqsha.checkout.too_many_attempts');

            return;
        }

        $data = $this->validate();

        try {
            $order = $placement->place($cart->lines(), array_merge($data, [
                'customer_alt_phone' => $this->customer_alt_phone ?: null,
                'notes' => $this->notes ?: null,
                'payment_reference' => $this->payment_reference ?: null,
                'channel' => 'web',
                'session_id' => session()->getId(),
                'user_id' => auth()->id(),
            ]));
        } catch (InsufficientStockException) {
            $this->error = __('naqsha.checkout.stock_conflict');

            return;
        }

        RateLimiter::hit($throttleKey, 3600);
        $cart->clear();
        OrderAccess::grant($order);

        $this->redirectRoute('storefront.confirmation', ['orderNumber' => $order->order_number], navigate: true);
    }

    public function render()
    {
        $cart = app(Cart::class);

        return view('livewire.storefront.checkout-page', [
            'lines' => $cart->lines(),
            'subtotal' => $cart->subtotal(),
            'discountTotal' => $cart->discountTotal(),
            'paymentMethods' => PaymentMethod::available(),
        ])->title(__('naqsha.checkout.title'))->layoutData([
            'robots' => 'noindex, nofollow',
        ]);
    }
}
