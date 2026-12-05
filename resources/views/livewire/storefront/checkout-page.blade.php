@php
    use App\Enums\PaymentMethod;
    use App\Support\Locale;
    $locale = Locale::current();
@endphp

<div class="space-y-8">
    <div class="border-b border-stone-200/80 pb-4">
        <span class="text-xs font-bold uppercase tracking-widest text-amber-700">{{ $locale === 'ar' ? 'إتمام الطلب والدفع' : 'SECURE CHECKOUT' }}</span>
        <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-950 mt-1">{{ __('naqsha.checkout.title') }}</h1>
    </div>

    @if ($error)
        <p class="rounded-2xl bg-red-50 px-4 py-3 text-xs font-bold text-red-700 border border-red-200">{{ $error }}</p>
    @endif

    @if ($this->unfilledLines->isNotEmpty())
        <div class="rounded-2xl bg-amber-50 px-5 py-4 text-xs text-amber-900 border border-amber-200/80 space-y-2">
            <p class="font-bold">⚠️ {{ __('naqsha.checkout.unfilled_warning') }}</p>
            <ul class="space-y-1.5">
                @foreach ($this->unfilledLines as $line)
                    <li class="flex flex-wrap items-center justify-between gap-2 bg-white/60 p-2 rounded-xl">
                        <span class="font-semibold">{{ $line->can->name }}</span>
                        <a href="{{ route('storefront.fill', $line->id) }}" wire:navigate
                           class="font-bold text-amber-800 underline hover:text-amber-950">
                            {{ __('naqsha.builder.fill_now') }} →
                        </a>
                    </li>
                @endforeach
            </ul>
        </div>
    @endif

    <form wire:submit="placeOrder" class="grid gap-8 lg:grid-cols-[1fr_22rem] items-start">
        <div class="space-y-6">
            {{-- Fulfillment Method --}}
            <section class="space-y-4 rounded-3xl border border-stone-200/90 bg-white p-6 sm:p-7 shadow-2xs">
                <h2 class="text-base font-extrabold text-stone-950">{{ __('naqsha.fulfillment.type') }}</h2>

                <div class="grid gap-3 sm:grid-cols-2">
                    <label @class([
                        'flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition-all',
                        'border-stone-900 bg-stone-50 ring-1 ring-stone-900' => $fulfillment_type === \App\Enums\FulfillmentType::Delivery->value,
                        'border-stone-200 hover:border-amber-400 hover:bg-stone-50/50' => $fulfillment_type !== \App\Enums\FulfillmentType::Delivery->value,
                    ])>
                        <input type="radio" wire:model.live="fulfillment_type" value="{{ \App\Enums\FulfillmentType::Delivery->value }}"
                               class="mt-1 accent-stone-900">
                        <span>
                            <span class="block font-bold text-stone-900 text-xs sm:text-sm">{{ __('naqsha.fulfillment.delivery') }}</span>
                            <span class="block text-xs text-stone-500 mt-0.5">{{ __('naqsha.checkout.zone') }} + {{ __('naqsha.common.delivery_fee') }}</span>
                        </span>
                    </label>

                    <label @class([
                        'flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition-all',
                        'border-stone-900 bg-stone-50 ring-1 ring-stone-900' => $fulfillment_type === \App\Enums\FulfillmentType::Pickup->value,
                        'border-stone-200 hover:border-amber-400 hover:bg-stone-50/50' => $fulfillment_type !== \App\Enums\FulfillmentType::Pickup->value,
                    ])>
                        <input type="radio" wire:model.live="fulfillment_type" value="{{ \App\Enums\FulfillmentType::Pickup->value }}"
                               class="mt-1 accent-stone-900">
                        <span>
                            <span class="block font-bold text-stone-900 text-xs sm:text-sm">{{ __('naqsha.fulfillment.pickup') }}</span>
                            <span class="block text-xs text-emerald-700 font-bold mt-0.5">{{ __('naqsha.common.free') }} ({{ __('naqsha.fulfillment.pickup_note') }})</span>
                        </span>
                    </label>
                </div>

                @if ($this->isPickup)
                    <div class="rounded-2xl border border-amber-200/80 bg-amber-50/50 p-4 text-xs text-stone-800 space-y-1">
                        <p class="font-bold text-amber-900">📍 {{ __('naqsha.checkout.pickup_from', ['brand' => Locale::brand()]) }}</p>
                        <p class="text-stone-600">{{ \App\Support\StoreDetails::address() }}</p>
                        <p class="text-[11px] text-stone-500">{{ __('naqsha.checkout.pickup_hours', ['hours' => \App\Support\StoreDetails::hours()]) }}</p>
                    </div>
                @endif
            </section>

            {{-- Customer Details --}}
            <section class="space-y-4 rounded-3xl border border-stone-200/90 bg-white p-6 sm:p-7 shadow-2xs">
                <h2 class="text-base font-extrabold text-stone-950">{{ __('naqsha.checkout.customer_details') }}</h2>

                <div class="grid gap-4 sm:grid-cols-2">
                    <x-storefront.field name="customer_name" :label="__('naqsha.checkout.name')" required />
                    <x-storefront.field name="customer_email" :label="__('naqsha.auth.email')" type="email" inputmode="email" dir="ltr" />
                    <x-storefront.field name="customer_phone" :label="__('naqsha.checkout.phone')"
                                        type="tel" inputmode="tel" dir="ltr" required />
                    <x-storefront.field name="customer_alt_phone" :label="__('naqsha.checkout.alt_phone')"
                                        type="tel" inputmode="tel" dir="ltr" />

                    @unless ($this->isPickup)
                        <div>
                            <label for="delivery_zone_id" class="mb-1 block text-xs font-bold text-stone-700">
                                {{ __('naqsha.checkout.zone') }} <span class="text-red-600">*</span>
                            </label>
                            <select id="delivery_zone_id" wire:model.live="delivery_zone_id"
                                    class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-xs focus:border-amber-500 focus:outline-none">
                                <option value="">{{ __('naqsha.checkout.zone_placeholder') }}</option>
                                @foreach ($this->zones as $zone)
                                    <option value="{{ $zone->id }}">
                                        {{ $zone->label }} — {{ number_format((float) $zone->base_fee, 0) }} {{ \App\Support\Locale::currencySymbol() }}
                                    </option>
                                @endforeach
                            </select>
                            @error('delivery_zone_id')
                                <p class="mt-1 text-xs text-red-600">{{ $message }}</p>
                            @enderror
                        </div>
                    @endunless
                </div>

                @unless ($this->isPickup)
                    <x-storefront.field name="address_line" :label="__('naqsha.checkout.address')" textarea required />

                    {{-- Map Pin Location Picker --}}
                    <div wire:ignore class="space-y-2 pt-2"
                         x-data="{
                            lat: @entangle('latitude').live,
                            lng: @entangle('longitude').live,
                            map: null,
                            marker: null,
                            initMap() {
                                if (this.map) return;
                                // Aleppo city centre — where the shop delivers.
                                const defaultLat = this.lat || 36.2021;
                                const defaultLng = this.lng || 37.1343;
                                const container = document.getElementById('map-picker');
                                if (!container) return;

                                this.map = L.map(container).setView([defaultLat, defaultLng], this.lat ? 15 : 12);
                                L.tileLayer('https://{s}.tile.openstreetmap.org/{z}/{x}/{y}.png', {
                                    attribution: '© OpenStreetMap contributors'
                                }).addTo(this.map);

                                if (this.lat && this.lng) {
                                    this.marker = L.marker([this.lat, this.lng], { draggable: true }).addTo(this.map);
                                    this.marker.on('dragend', (e) => {
                                        const pos = e.target.getLatLng();
                                        this.lat = pos.lat;
                                        this.lng = pos.lng;
                                        $wire.setCoordinates(pos.lat, pos.lng);
                                    });
                                }

                                this.map.on('click', (e) => {
                                    const { lat, lng } = e.latlng;
                                    this.lat = lat;
                                    this.lng = lng;
                                    $wire.setCoordinates(lat, lng);
                                    if (this.marker) {
                                        this.marker.setLatLng([lat, lng]);
                                    } else {
                                        this.marker = L.marker([lat, lng], { draggable: true }).addTo(this.map);
                                        this.marker.on('dragend', (ev) => {
                                            const pos = ev.target.getLatLng();
                                            this.lat = pos.lat;
                                            this.lng = pos.lng;
                                            $wire.setCoordinates(pos.lat, pos.lng);
                                        });
                                    }
                                });
                            }
                         }"
                         x-init="$nextTick(() => initMap())">
                        <label class="mb-1 block text-xs font-bold text-stone-700">
                            {{ __('naqsha.fulfillment.pin_location') }}
                            <span class="text-stone-400 font-normal">({{ __('naqsha.common.optional') }})</span>
                        </label>
                        <div id="map-picker" class="h-64 w-full rounded-2xl border border-stone-300 z-0 overflow-hidden shadow-2xs"></div>
                        <template x-if="lat && lng">
                            <p class="text-xs text-emerald-700 font-bold pt-1">
                                ✓ {{ __('naqsha.fulfillment.pinned_location') }}: <span x-text="lat.toFixed(5) + ', ' + lng.toFixed(5)"></span>
                            </p>
                        </template>
                    </div>
                @endunless

                <x-storefront.field name="notes" :label="__('naqsha.checkout.notes')" textarea />
            </section>

            {{-- Payment Method --}}
            <section class="space-y-4 rounded-3xl border border-stone-200/90 bg-white p-6 sm:p-7 shadow-2xs">
                <h2 class="text-base font-extrabold text-stone-950">{{ __('naqsha.checkout.payment') }}</h2>

                <div @class(['grid gap-3', 'sm:grid-cols-2' => count($paymentMethods) > 1])>
                    @foreach ($paymentMethods as $method)
                        <label @class([
                            'flex cursor-pointer items-start gap-3 rounded-2xl border p-4 transition-all',
                            'border-stone-900 bg-stone-50 ring-1 ring-stone-900' => $payment_method === $method->value,
                            'border-stone-200 hover:border-amber-400 hover:bg-stone-50/50' => $payment_method !== $method->value,
                        ])>
                            <input type="radio" wire:model.live="payment_method" value="{{ $method->value }}"
                                   class="mt-1 accent-stone-900">
                            <span>
                                <span class="block font-bold text-stone-900 text-xs sm:text-sm">{{ $method->label() }}</span>
                                @if ($method === PaymentMethod::CashOnDelivery)
                                    <span class="block text-xs text-stone-500 mt-0.5">{{ __('naqsha.checkout.cash_note') }}</span>
                                @else
                                    <span class="block text-xs text-stone-500 mt-0.5">{{ __('naqsha.checkout.payment_reference_help') }}</span>
                                @endif
                            </span>
                        </label>
                    @endforeach
                </div>

                @if ($payment_method === PaymentMethod::ShamCash->value)
                    <x-storefront.sham-cash-details :amount="$this->total" />

                    <x-storefront.field name="payment_reference"
                                        :label="__('naqsha.checkout.payment_reference')"
                                        dir="ltr" required />

                    <p class="rounded-2xl bg-amber-50/60 border border-amber-200/60 px-4 py-3 text-xs text-amber-900 leading-relaxed">
                        🛡️ {{ __('naqsha.checkout.reservation_note', ['hours' => config('naqsha.inventory.reservation_hours')]) }}
                    </p>
                @else
                    <p class="rounded-2xl bg-emerald-50/70 border border-emerald-200/70 px-4 py-3 text-xs text-emerald-900 leading-relaxed">
                        💵 {{ __($this->isPickup ? 'naqsha.checkout.cash_due_pickup' : 'naqsha.checkout.cash_due', ['amount' => number_format($this->total).' '.Locale::currencySymbol()]) }}
                    </p>
                @endif
            </section>
        </div>

        {{-- Order Summary Aside --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="space-y-5 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-stone-950">{{ __('naqsha.checkout.summary') }}</h2>

                <ul class="space-y-3 text-xs divide-y divide-stone-100">
                    @foreach ($lines as $line)
                        <li class="pt-2 first:pt-0">
                            <div class="flex justify-between gap-2 font-bold text-stone-900">
                                <span class="truncate">{{ $line->can->name }}</span>
                                <span class="numeric text-amber-800">× {{ $line->quantity }}</span>
                            </div>
                            <ul class="mt-1 space-y-0.5 ps-2 text-[11px] text-stone-500">
                                @foreach ($line->items as $row)
                                    <li class="flex justify-between gap-2">
                                        <span class="truncate">{{ $row['product']->name }}</span>
                                        <span class="numeric">× {{ $row['quantity'] * $line->quantity }}</span>
                                    </li>
                                @endforeach
                            </ul>
                        </li>
                    @endforeach
                </ul>

                <dl class="space-y-2 border-t border-stone-100 pt-3 text-xs">
                    <div class="flex justify-between text-stone-600">
                        <dt>{{ __('naqsha.common.subtotal') }}</dt>
                        <dd><x-storefront.price :amount="$subtotal" class="font-bold text-stone-900" /></dd>
                    </div>
                    @if ($discountTotal > 0)
                        <div class="flex justify-between text-emerald-700 font-bold">
                            <dt>{{ __('naqsha.common.discount') }}</dt>
                            <dd>− <x-storefront.price :amount="$discountTotal" /></dd>
                        </div>
                    @endif
                    <div class="flex justify-between text-stone-600">
                        <dt>{{ __('naqsha.common.delivery_fee') }}</dt>
                        <dd><x-storefront.price :amount="$this->deliveryFee" class="font-bold text-stone-900" /></dd>
                    </div>
                    <div class="flex justify-between border-t border-stone-100 pt-3 text-base font-extrabold text-stone-950">
                        <dt>{{ __('naqsha.common.total') }}</dt>
                        <dd><x-storefront.price :amount="$this->total" class="text-2xl font-black" /></dd>
                    </div>
                </dl>

                <button type="submit"
                        wire:loading.attr="disabled"
                        class="w-full rounded-2xl bg-stone-900 py-4 text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all disabled:opacity-60">
                    <span wire:loading.remove wire:target="placeOrder">{{ __('naqsha.checkout.place_order') }} →</span>
                    <span wire:loading wire:target="placeOrder">{{ __('naqsha.common.loading') }}</span>
                </button>
            </div>
        </aside>
    </form>
</div>

