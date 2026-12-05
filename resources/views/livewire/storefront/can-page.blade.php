@php
    use App\Support\Locale;
    $locale = Locale::current();
@endphp

<div class="space-y-10">
    {{-- Luxury Wizard Stepper --}}
    <ol class="flex flex-wrap items-center gap-2 sm:gap-3 text-xs font-bold">
        <li class="flex items-center gap-2 rounded-full bg-stone-900 px-4 py-2 text-amber-300 shadow-xs border border-amber-400/30">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-amber-400/20 text-xs text-amber-300">1</span>
            <span>{{ __('naqsha.builder.wizard_step_1') }}</span>
        </li>
        @if ($this->canItemsEnabled)
            <li class="flex items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2 text-stone-600 shadow-2xs">
                <span class="grid h-5 w-5 place-items-center rounded-full bg-stone-100 text-xs font-bold text-stone-800">2</span>
                <span>{{ __('naqsha.builder.wizard_step_2') }}</span>
            </li>
        @endif
        <li class="flex items-center gap-2 rounded-full border border-stone-200 bg-white px-4 py-2 text-stone-600 shadow-2xs">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-stone-100 text-xs font-bold text-stone-800">
                {{ $this->canItemsEnabled ? '3' : '2' }}
            </span>
            <span>{{ __('naqsha.builder.wizard_step_3') }}</span>
        </li>
    </ol>

    <div class="grid gap-10 lg:grid-cols-[1fr_24rem] items-start">
        <section class="overflow-hidden rounded-3xl border border-stone-200/90 bg-white p-6 sm:p-8 shadow-sm space-y-6">
            <div class="grid gap-8 sm:grid-cols-[20rem_1fr] items-start">
                <div>
                    <x-storefront.product-gallery :product="$can" />
                </div>

                <div class="space-y-4">
                    @if ($can->tags && $can->tags->isNotEmpty())
                        <div class="flex flex-wrap gap-2">
                            @foreach ($can->tags as $tag)
                                <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold shadow-xs"
                                      style="background-color: {{ $tag->color }}15; color: {{ $tag->color }}; border: 1px solid {{ $tag->color }}35;">
                                    {{ $tag->name }}
                                </span>
                            @endforeach
                        </div>
                    @endif

                    <h1 class="text-2xl sm:text-3xl font-extrabold text-stone-950 tracking-tight">{{ $can->name }}</h1>
                    <p class="text-xs sm:text-sm text-stone-600 leading-relaxed">{{ $can->description }}</p>

                    <div class="flex flex-wrap gap-4 text-xs text-stone-600 py-1">
                        @if ($this->canItemsEnabled)
                            <div class="rounded-xl bg-stone-100 px-3 py-1.5 font-semibold text-stone-800">
                                {{ __('naqsha.catalog.capacity', ['count' => $this->capacity]) }}
                            </div>
                        @endif

                        @if ($can->canSpec?->material)
                            <div class="rounded-xl bg-stone-100 px-3 py-1.5 font-semibold text-stone-800">
                                {{ __('naqsha.catalog.material') }}: {{ $can->canSpec->material }}
                            </div>
                        @endif
                    </div>

                    <div class="flex items-center gap-4 pt-2">
                        <x-storefront.price :amount="$can->price" class="text-2xl font-black text-stone-950" />
                        <x-storefront.stock-badge :available="$this->available" :product="$can" />
                    </div>

                    @if ($can->length || $can->width || $can->height || $can->weight)
                        <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-4 mt-3">
                            <h4 class="font-bold text-[11px] uppercase tracking-widest text-stone-500 mb-2">
                                {{ __('naqsha.filament.specifications') }}
                            </h4>
                            <div class="grid grid-cols-2 gap-2 text-xs">
                                @if ($can->length)
                                    <div><span class="text-stone-400">{{ __('naqsha.filament.length') }}:</span> <span class="font-bold text-stone-900">{{ $can->length }} cm</span></div>
                                @endif
                                @if ($can->width)
                                    <div><span class="text-stone-400">{{ __('naqsha.filament.width') }}:</span> <span class="font-bold text-stone-900">{{ $can->width }} cm</span></div>
                                @endif
                                @if ($can->height)
                                    <div><span class="text-stone-400">{{ __('naqsha.filament.height') }}:</span> <span class="font-bold text-stone-900">{{ $can->height }} cm</span></div>
                                @endif
                                @if ($can->weight)
                                    <div><span class="text-stone-400">{{ __('naqsha.filament.weight') }}:</span> <span class="font-bold text-stone-900">{{ $can->weight }} g</span></div>
                                @endif
                            </div>
                        </div>
                    @endif

                    @if ($can->min_order_qty)
                        <p class="text-xs font-semibold text-amber-800 bg-amber-50 rounded-xl px-3 py-1.5 border border-amber-200/80">
                            ℹ️ {{ __('naqsha.catalog.min_order', ['count' => $can->min_order_qty]) }}
                        </p>
                    @endif
                </div>
            </div>
        </section>

        {{-- Quantity and Commit Aside --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="space-y-5 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <h2 class="text-base font-extrabold text-stone-950">{{ __('naqsha.builder.step_can') }}</h2>

                @if ($notice)
                    <p class="rounded-xl bg-amber-50 px-3.5 py-2 text-xs font-semibold text-amber-800 border border-amber-200">{{ $notice }}</p>
                @endif

                <div class="flex items-center justify-between gap-3">
                    <span class="text-xs font-bold text-stone-700 uppercase tracking-wider">{{ __('naqsha.common.quantity') }}</span>
                    <x-storefront.quantity-stepper
                        :value="$quantity"
                        :min="$can->minOrderQty()"
                        :max="$this->available"
                        decrement="decrementQuantity"
                        increment="incrementQuantity" />
                </div>

                <dl class="space-y-1 border-t border-stone-100 pt-3">
                    <div class="flex justify-between text-base font-extrabold text-stone-950">
                        <dt>{{ __('naqsha.common.subtotal') }}</dt>
                        <dd><x-storefront.price :amount="$this->subtotal" class="text-xl font-black" /></dd>
                    </div>
                </dl>

                @if ($this->canItemsEnabled)
                    <button type="button" wire:click="addToCart"
                            @disabled($this->available < 1)
                            class="w-full rounded-2xl bg-stone-900 px-4 py-3.5 text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all disabled:opacity-40">
                        {{ __('naqsha.builder.add_can_to_cart') }} — {{ __('naqsha.builder.customize_items') }} →
                    </button>

                    <button type="button" wire:click="addDirectly"
                            @disabled($this->available < 1)
                            class="w-full rounded-2xl border border-stone-200 bg-stone-50 px-4 py-3 text-xs font-bold text-stone-800 hover:bg-stone-100 transition disabled:opacity-40">
                        {{ __('naqsha.builder.choose_can_directly') }}
                    </button>

                    <p class="text-xs text-stone-500 text-center">
                        @if ($this->setCount > 0)
                            {{ __('naqsha.builder.next_step_with_sets', ['count' => $this->setCount]) }}
                        @else
                            {{ __('naqsha.builder.next_step') }}
                        @endif
                    </p>
                @else
                    <button type="button" wire:click="addToCart"
                            @disabled($this->available < 1)
                            class="w-full rounded-2xl bg-stone-900 px-4 py-3.5 text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all disabled:opacity-40">
                        {{ __('naqsha.builder.add_to_cart') }}
                    </button>
                @endif
            </div>
        </aside>
    </div>
</div>

