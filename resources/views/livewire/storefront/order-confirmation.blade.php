@php
    use App\Enums\PaymentMethod;
    use App\Enums\OrderStatus;
    use App\Support\Locale;
    use App\Support\StoreDetails;
@endphp

<div class="mx-auto max-w-2xl space-y-6">
    @if (! $this->hasAccess)
        {{-- The order number alone does not open an order: it carries an address and a phone number. --}}
        <section class="rounded-2xl border border-stone-200 bg-white p-6 sm:p-8 space-y-4 shadow-xs">
            <div class="text-center space-y-2">
                <div class="mx-auto grid h-12 w-12 place-items-center rounded-full bg-stone-900 text-xl text-amber-300">🔒</div>
                <h1 class="text-xl font-extrabold text-stone-950">{{ __('naqsha.order_access.title') }}</h1>
                <p class="text-sm text-stone-600">{{ __('naqsha.order_access.body', ['number' => $order->order_number]) }}</p>
            </div>

            <form wire:submit="unlock" class="space-y-3 max-w-sm mx-auto">
                <x-storefront.field name="lookup_phone" :label="__('naqsha.checkout.phone')"
                                    type="tel" inputmode="tel" autocomplete="tel" dir="ltr" required />
                @if ($lookupError)
                    <p class="text-xs font-semibold text-red-700">{{ $lookupError }}</p>
                @endif
                <button type="submit" wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-stone-900 px-4 py-3 text-sm font-bold text-amber-300 hover:bg-stone-800 disabled:opacity-60">
                    {{ __('naqsha.order_access.unlock') }}
                </button>
            </form>
        </section>
    @else
    {{-- Status Banner --}}
    @if ($order->status === OrderStatus::Cancelled)
        <section class="rounded-2xl border border-red-200 bg-red-50 p-8 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-red-600 text-2xl text-white">✕</div>
            <h1 class="mt-4 text-2xl font-bold text-red-900">{{ __('naqsha.order_status.cancelled') }}</h1>
            <p class="mt-2 text-red-800">
                {{ __('naqsha.checkout.success_body', ['number' => $order->order_number]) }}
            </p>
            @if ($order->rejection_reason ?: $order->cancellation_reason)
                <div class="mt-4 rounded-xl border border-red-300 bg-white p-4 text-sm font-semibold text-red-800">
                    {{ __('naqsha.emails.rejection_reason', ['reason' => $order->rejection_reason ?: $order->cancellation_reason]) }}
                </div>
            @endif
        </section>
    @else
        <section class="rounded-2xl border border-emerald-200 bg-emerald-50 p-8 text-center">
            <div class="mx-auto grid h-14 w-14 place-items-center rounded-full bg-emerald-600 text-2xl text-white">✓</div>
            <h1 class="mt-4 text-2xl font-bold text-emerald-900">{{ __('naqsha.checkout.success_title') }}</h1>
            <p class="mt-2 text-emerald-800">
                {{ __('naqsha.checkout.success_body', ['number' => $order->order_number]) }}
            </p>
            @if ($order->isAwaitingPaymentReview())
                <p class="mt-2 text-sm text-emerald-700">{{ __('naqsha.checkout.payment_under_review') }}</p>
            @elseif ($order->canSubmitPayment())
                <p class="mt-2 text-sm text-emerald-700">
                    {{ __('naqsha.checkout.reservation_note', ['hours' => config('naqsha.inventory.reservation_hours')]) }}
                </p>
            @elseif ($order->isCashOnDelivery() && ! $order->isPaid())
                <p class="mt-3 rounded-xl bg-white/70 px-4 py-3 text-sm font-semibold text-emerald-900">
                    💵 {{ __($order->isPickup() ? 'naqsha.checkout.cash_due_pickup' : 'naqsha.checkout.cash_due', ['amount' => number_format((float) $order->total).' '.Locale::currencySymbol()]) }}
                </p>
            @endif
        </section>
    @endif

    {{-- Sham Cash: where to pay, then the transfer details --}}
    @if ($order->canSubmitPayment())
        <section class="rounded-2xl border border-amber-300 bg-amber-50/60 p-6 space-y-4">
            <div class="flex items-center gap-3">
                <span class="text-2xl">💳</span>
                <div>
                    <h3 class="font-bold text-amber-950">{{ __('naqsha.payment_method.sham_cash') }}</h3>
                    <p class="text-xs text-amber-800">{{ $order->isAwaitingPaymentReview() ? __('naqsha.checkout.payment_under_review') : __('naqsha.order_status.pending_payment') }}</p>
                </div>
            </div>

            @if ($paymentSuccessMessage)
                <div class="rounded-xl bg-emerald-100 p-3 text-xs font-bold text-emerald-800 border border-emerald-300">
                    {{ $paymentSuccessMessage }}
                </div>
            @endif

            @unless ($order->isAwaitingPaymentReview())
                <x-storefront.sham-cash-details :amount="$order->total" class="bg-white" />
            @endunless

            <form wire:submit="submitPayment" class="space-y-3">
                <div>
                    <label for="payment_reference" class="block text-xs font-bold text-amber-900 mb-1">
                        {{ __('naqsha.checkout.payment_reference') }} <span class="text-red-600">*</span>
                    </label>
                    <input id="payment_reference" type="text" wire:model="payment_reference" dir="ltr"
                           class="w-full rounded-xl border border-amber-300 bg-white px-3.5 py-2.5 text-sm text-stone-900 focus:outline-none focus:ring-2 focus:ring-amber-500">
                    @error('payment_reference')
                        <p class="mt-1 text-xs text-red-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                <div>
                    <label for="receipt" class="block text-xs font-bold text-amber-900 mb-1">{{ __('naqsha.checkout.receipt') }}</label>
                    <input id="receipt" type="file" wire:model="receipt" accept="image/jpeg,image/png,image/webp,application/pdf"
                           class="w-full text-xs text-stone-600 file:me-3 file:py-2 file:px-4 file:rounded-xl file:border-0 file:text-xs file:font-semibold file:bg-amber-600 file:text-white hover:file:bg-amber-700">
                    @error('receipt')
                        <p class="mt-1 text-xs text-red-600 font-semibold">{{ $message }}</p>
                    @enderror
                </div>

                @if ($paymentError)
                    <p class="text-xs font-semibold text-red-700">{{ $paymentError }}</p>
                @endif

                <button type="submit" wire:loading.attr="disabled"
                        class="w-full rounded-xl bg-amber-600 px-4 py-2.5 text-xs font-bold text-white hover:bg-amber-700 transition disabled:opacity-60">
                    <span wire:loading.remove wire:target="submitPayment">{{ __('naqsha.checkout.send_payment') }}</span>
                    <span wire:loading wire:target="submitPayment">{{ __('naqsha.common.loading') }}</span>
                </button>
            </form>
        </section>
    @endif

    {{-- Order Summary Card --}}
    <section class="space-y-4 rounded-2xl border border-naqsha-200 bg-white p-5 shadow-xs">
        <div class="flex flex-wrap items-center justify-between gap-2">
            <h2 class="text-lg font-bold">{{ __('naqsha.checkout.summary') }}</h2>
            <span class="rounded-full px-3 py-1 text-xs font-bold bg-stone-100 text-stone-800 border border-stone-200">
                {{ $order->status->label() }}
            </span>
        </div>

        @foreach ($order->canItems as $canItem)
            <div class="rounded-xl border border-naqsha-100 p-4">
                <div class="flex justify-between gap-2 font-medium">
                    <span>{{ $canItem->product_name }}</span>
                    <span class="numeric">× {{ $canItem->quantity }}</span>
                </div>
                @if (! empty($canItem->custom_fields))
                    <p class="mt-1 text-xs text-stone-500">
                        @foreach ($canItem->custom_fields as $label => $value)
                            <span>{{ $label }}: <span class="font-semibold text-stone-700">{{ $value }}</span></span>@unless ($loop->last) · @endunless
                        @endforeach
                    </p>
                @endif
                @if ($canItem->hospitalityItems->isNotEmpty())
                    <ul class="mt-2 space-y-1 text-sm text-naqsha-700">
                        @foreach ($canItem->hospitalityItems as $item)
                            <li class="flex justify-between gap-2">
                                <span>{{ $item->product_name }}</span>
                                <span class="numeric">× {{ $item->quantity }}</span>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>
        @endforeach

        <dl class="space-y-1 border-t border-naqsha-100 pt-3 text-sm">
            <div class="flex justify-between">
                <dt>{{ __('naqsha.common.subtotal') }}</dt>
                <dd><x-storefront.price :amount="$order->subtotal" /></dd>
            </div>
            @if ((float) $order->discount_total > 0)
                <div class="flex justify-between text-emerald-700">
                    <dt>{{ __('naqsha.common.discount') }}</dt>
                    <dd>− <x-storefront.price :amount="$order->discount_total" /></dd>
                </div>
            @endif
            <div class="flex justify-between">
                <dt>{{ __('naqsha.common.delivery_fee') }}</dt>
                <dd><x-storefront.price :amount="$order->delivery_fee" /></dd>
            </div>
            <div class="flex justify-between border-t border-naqsha-100 pt-2 text-base font-bold">
                <dt>{{ __('naqsha.common.total') }}</dt>
                <dd><x-storefront.price :amount="$order->total" /></dd>
            </div>
        </dl>

        <div class="border-t border-naqsha-100 pt-3 text-sm text-naqsha-700 space-y-1">
            <p><span class="font-medium">{{ __('naqsha.fulfillment.type') }}:</span> {{ $order->fulfillment_type?->label() ?? __('naqsha.fulfillment.delivery') }}</p>
            @if ($order->isPickup())
                <p class="text-amber-800 font-medium">📍 {{ __('naqsha.checkout.pickup_from', ['brand' => Locale::brand()]) }} — {{ StoreDetails::address() }}</p>
                <p class="text-xs text-stone-500">{{ __('naqsha.checkout.pickup_hours', ['hours' => StoreDetails::hours()]) }}</p>
            @else
                @if ($order->deliveryZone)
                    <p>{{ __('naqsha.checkout.zone') }}: {{ $order->deliveryZone->label }}</p>
                @endif
                @if ($order->address_line)
                    <p>{{ __('naqsha.checkout.address') }}: {{ $order->address_line }}</p>
                @endif
                @if ($order->latitude && $order->longitude)
                    <a href="https://www.google.com/maps?q={{ $order->latitude }},{{ $order->longitude }}"
                       target="_blank" class="text-emerald-700 underline flex items-center gap-1 font-medium">
                        📍 {{ __('naqsha.fulfillment.view_on_map') }}
                    </a>
                @endif
            @endif
            <p><span class="font-medium">{{ __('naqsha.checkout.payment') }}:</span> {{ $order->payment_method->label() }}</p>
            @if ($order->payment_reference)
                <p><span class="font-medium">{{ __('naqsha.checkout.payment_reference') }}:</span>
                    <span class="numeric font-bold text-stone-900">{{ $order->payment_reference }}</span>
                </p>
            @endif
        </div>
    </section>

    {{-- Product Reviews Section (When Completed) --}}
    @if ($order->isCompleted())
        <section class="space-y-4 rounded-2xl border border-amber-200 bg-amber-50/40 p-6 shadow-xs">
            <div class="flex items-center gap-2">
                <span class="text-xl">⭐</span>
                <h3 class="text-base font-extrabold text-stone-900">{{ __('naqsha.reviews.title') }}</h3>
            </div>

            @if ($reviewSuccessMessage)
                <div class="rounded-xl bg-emerald-100 p-3 text-xs font-bold text-emerald-800 border border-emerald-300">
                    {{ $reviewSuccessMessage }}
                </div>
            @endif

            @if ($this->unreviewedProducts->isNotEmpty())
                <p class="text-xs text-stone-600">{{ __('naqsha.reviews.review_products_prompt') }}</p>
                <div class="space-y-4">
                    @foreach ($this->unreviewedProducts as $prod)
                        <div class="rounded-xl border border-stone-200 bg-white p-4 space-y-3">
                            <div class="flex items-center gap-3">
                                @if ($img = $prod->getFirstMediaUrl('primary_image', 'medium'))
                                    <img src="{{ $img }}" alt="{{ $prod->name }}" class="h-12 w-12 rounded-lg object-cover border border-stone-200">
                                @else
                                    <div class="h-12 w-12 rounded-lg bg-stone-100 grid place-items-center text-lg">🎁</div>
                                @endif
                                <div class="flex-1">
                                    <h4 class="font-bold text-sm text-stone-900">{{ $prod->name }}</h4>
                                </div>
                            </div>

                            {{-- Star Rating (1 to 5) --}}
                            <div>
                                <label class="block text-xs font-semibold text-stone-700 mb-1">{{ __('naqsha.reviews.rating') }} (1 - 5 {{ __('naqsha.reviews.stars') }}):</label>
                                <div class="flex items-center gap-2">
                                    @for ($s = 1; $s <= 5; $s++)
                                        <button type="button" wire:click="$set('ratings.{{ $prod->id }}', {{ $s }})"
                                                class="text-2xl transition hover:scale-110 focus:outline-none {{ ($ratings[$prod->id] ?? 5) >= $s ? 'text-amber-400' : 'text-stone-300' }}">
                                            ★
                                        </button>
                                    @endfor
                                    <span class="text-xs font-bold text-stone-600 ms-2">({{ $ratings[$prod->id] ?? 5 }} / 5)</span>
                                </div>
                            </div>

                            {{-- Comment --}}
                            <div>
                                <textarea wire:model="comments.{{ $prod->id }}" rows="2"
                                          placeholder="{{ __('naqsha.reviews.comment') }}"
                                          class="w-full rounded-xl border border-stone-300 p-2 text-xs focus:ring-1 focus:ring-amber-500 focus:outline-none"></textarea>
                            </div>

                            <button type="button" wire:click="submitReview({{ $prod->id }})"
                                    class="rounded-xl bg-amber-600 px-4 py-2 text-xs font-bold text-white hover:bg-amber-700 transition">
                                {{ __('naqsha.reviews.submit') }}
                            </button>
                        </div>
                    @endforeach
                </div>
            @else
                <p class="text-xs font-semibold text-emerald-700 bg-emerald-50 p-3 rounded-xl border border-emerald-200">
                    ✓ {{ __('naqsha.reviews.all_reviewed') }}
                </p>
            @endif
        </section>
    @endif

    @endif

    @if (config('naqsha.checkout.whatsapp_number'))
        <a href="https://wa.me/{{ preg_replace('/\D/', '', config('naqsha.checkout.whatsapp_number')) }}?text={{ urlencode($order->order_number) }}"
           class="block rounded-xl bg-emerald-600 px-4 py-3 text-center font-semibold text-white hover:bg-emerald-700">
            WhatsApp
        </a>
    @endif

    <a href="{{ route('storefront.home') }}"
       class="block rounded-xl border border-naqsha-300 px-4 py-3 text-center font-semibold hover:bg-naqsha-100">
        {{ __('naqsha.nav.home') }}
    </a>
</div>
