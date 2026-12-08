<?php

namespace App\Livewire\Storefront;

use App\Models\Order;
use App\Models\Review;
use App\Services\Orders\OrderWorkflowService;
use App\Support\OrderAccess;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\RateLimiter;
use Livewire\Attributes\Computed;
use Livewire\Attributes\Layout;
use Livewire\Component;
use Livewire\WithFileUploads;

#[Layout('components.layouts.app')]
class OrderConfirmation extends Component
{
    use WithFileUploads;

    public Order $order;

    public string $lookup_phone = '';

    public ?string $lookupError = null;

    public string $payment_reference = '';

    public $receipt;

    public array $ratings = [];

    public array $comments = [];

    public ?string $paymentSuccessMessage = null;

    public ?string $paymentError = null;

    public ?string $reviewSuccessMessage = null;

    public function mount(string $orderNumber): void
    {
        $this->loadOrder($orderNumber);

        // The links in our own emails are signed, so following one opens the order directly.
        if (request()->hasValidSignature()) {
            OrderAccess::grant($this->order);
        }

        if ($this->hasAccess) {
            $this->prepareForms();
        }
    }

    #[Computed]
    public function hasAccess(): bool
    {
        return OrderAccess::allows($this->order);
    }

    /** Open the order by confirming the phone number it was placed with. */
    public function unlock(): void
    {
        $this->lookupError = null;
        $throttleKey = 'order-lookup:'.request()->ip().'|'.$this->order->id;

        if (RateLimiter::tooManyAttempts($throttleKey, 5)) {
            $this->lookupError = __('naqsha.checkout.too_many_attempts');

            return;
        }

        $this->validate(['lookup_phone' => ['required', 'string', 'max:30']], [], [
            'lookup_phone' => __('naqsha.checkout.phone'),
        ]);

        if (! $this->order->phoneMatches($this->lookup_phone)) {
            RateLimiter::hit($throttleKey, 600);
            $this->lookupError = __('naqsha.order_access.wrong_phone');

            return;
        }

        RateLimiter::clear($throttleKey);
        OrderAccess::grant($this->order);
        unset($this->hasAccess);
        $this->lookup_phone = '';
        $this->prepareForms();
    }

    public function submitPayment(OrderWorkflowService $workflow): void
    {
        $this->paymentError = null;

        if (! $this->hasAccess) {
            return;
        }

        if (! $this->order->canSubmitPayment()) {
            $this->paymentError = __('naqsha.checkout.payment_submit_closed');

            return;
        }

        $this->validate([
            'payment_reference' => ['required', 'string', 'max:120'],
            'receipt' => [
                'nullable',
                'file',
                'mimes:jpg,jpeg,png,webp,pdf',
                'mimetypes:image/jpeg,image/png,image/webp,application/pdf',
                'extensions:jpg,jpeg,png,webp,pdf',
                'max:5120',
            ],
        ], [], [
            'payment_reference' => __('naqsha.checkout.payment_reference'),
            'receipt' => __('naqsha.checkout.receipt'),
        ]);

        $receiptPath = $this->receipt?->store('receipts', config('filesystems.media_disk', 'public'));

        $this->order = $workflow->submitPayment($this->order, $this->payment_reference, $receiptPath);
        $this->receipt = null;

        $this->paymentSuccessMessage = __('naqsha.checkout.payment_submitted');
    }

    #[Computed]
    public function unreviewedProducts(): Collection
    {
        return $this->hasAccess ? $this->order->unreviewedProducts() : collect();
    }

    public function submitReview(int $productId): void
    {
        if (! $this->hasAccess || ! $this->order->isCompleted()) {
            return;
        }

        $rating = (int) ($this->ratings[$productId] ?? 5);
        if ($rating < 1 || $rating > 5) {
            $rating = 5;
        }

        $comment = trim((string) ($this->comments[$productId] ?? ''));

        if (! $this->order->items()->where('product_id', $productId)->exists()) {
            return;
        }

        $alreadyReviewed = Review::where('order_id', $this->order->id)
            ->where('product_id', $productId)
            ->exists();

        if ($alreadyReviewed) {
            return;
        }

        Review::create([
            'order_id' => $this->order->id,
            'product_id' => $productId,
            'user_id' => $this->order->user_id,
            'customer_name' => $this->order->customer_name,
            'customer_email' => $this->order->customerEmail(),
            'rating' => $rating,
            'comment' => $comment ?: null,
            'is_approved' => true,
        ]);

        $this->reviewSuccessMessage = __('naqsha.reviews.success');
        $this->loadOrder($this->order->order_number);
        unset($this->unreviewedProducts);
    }

    protected function loadOrder(string $orderNumber): void
    {
        $this->order = Order::query()
            ->with(['items.product', 'canItems.hospitalityItems', 'deliveryZone'])
            ->where('order_number', $orderNumber)
            ->firstOrFail();
    }

    protected function prepareForms(): void
    {
        $this->payment_reference = (string) $this->order->payment_reference;

        foreach ($this->unreviewedProducts as $product) {
            $this->ratings[$product->id] = request()->integer('rating', 5) ?: 5;
            $this->comments[$product->id] = '';
        }
    }

    public function render()
    {
        return view('livewire.storefront.order-confirmation')
            ->title($this->order->order_number)
            ->layoutData([
                'robots' => 'noindex, nofollow',
            ]);
    }
}
