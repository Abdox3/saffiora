@php
    use App\Enums\SelectionSource;
@endphp

<div class="space-y-8">
    {{-- Steps --}}
    <ol class="flex flex-wrap items-center gap-2 sm:gap-3 text-xs sm:text-sm">
        <li class="flex items-center gap-1.5 rounded-full border border-emerald-300 bg-emerald-50 px-3.5 py-1.5 font-medium text-emerald-800">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-emerald-600 text-xs font-bold text-white">✓</span>
            {{ __('naqsha.builder.wizard_step_1') }}
        </li>
        <li class="flex items-center gap-1.5 rounded-full bg-naqsha-600 px-3.5 py-1.5 font-semibold text-white shadow-sm">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-white/20 text-xs">2</span>
            {{ __('naqsha.builder.wizard_step_2') }}
        </li>
        <li class="flex items-center gap-1.5 rounded-full border border-naqsha-200 bg-white px-3.5 py-1.5 text-naqsha-700">
            <span class="grid h-5 w-5 place-items-center rounded-full bg-naqsha-100 text-xs font-bold text-naqsha-800">3</span>
            {{ __('naqsha.builder.wizard_step_3') }}
        </li>
    </ol>

    <div class="grid gap-8 lg:grid-cols-[1fr_22rem]">
        <div class="space-y-8">
            {{-- The can being filled, kept small: it is already chosen. --}}
            <section class="flex items-center gap-4 rounded-2xl border border-naqsha-200 bg-white p-4">
                <x-storefront.product-image :product="$can" prefer-spin class="h-20 w-20 shrink-0 rounded-xl" />

                <div class="min-w-0 flex-1">
                    <h1 class="truncate text-lg font-bold">{{ $can->name }}</h1>
                    <p class="text-sm text-naqsha-700">
                        {{ __('naqsha.catalog.capacity', ['count' => $this->capacity]) }}
                        · <span class="numeric">×{{ $quantity }}</span>
                    </p>
                </div>

                <a href="{{ route('storefront.can', $can->slug) }}" wire:navigate
                   class="shrink-0 text-sm text-naqsha-700 underline">
                    {{ __('naqsha.common.back') }}
                </a>
            </section>

            {{-- Recommended sets and the free picker sit together: two ways to answer the
                 same question, so moving between them costs nothing. --}}
            @if ($this->sets->isNotEmpty())
                <section class="space-y-4">
                    <header>
                        <h2 class="text-xl font-bold">
                            {{ $this->sets->count() === 1
                                ? __('naqsha.builder.suggested_for_you')
                                : __('naqsha.builder.suggested_sets') }}
                        </h2>
                        <p class="text-sm text-naqsha-700">{{ __('naqsha.builder.pick_set_or_items') }}</p>
                    </header>

                    <div class="grid gap-4 @if ($this->sets->count() > 1) sm:grid-cols-2 @endif">
                        @foreach ($this->sets as $set)
                            @php $applied = $this->isSetApplied($set->id); @endphp

                            <article @class([
                                'flex flex-col gap-3 rounded-2xl border bg-white p-5 transition',
                                'border-naqsha-600 ring-1 ring-naqsha-600' => $applied,
                                'border-naqsha-200' => ! $applied,
                            ])>
                                <div class="flex items-start justify-between gap-3">
                                    <div>
                                        <h3 class="font-semibold">{{ $set->name }}</h3>
                                        @if ($set->description)
                                            <p class="text-sm text-naqsha-700">{{ $set->description }}</p>
                                        @endif
                                    </div>
                                    @if ((float) $set->discount_percent > 0)
                                        <span class="rounded-full bg-emerald-100 px-2.5 py-1 text-xs font-semibold text-emerald-700">
                                            −<span class="numeric">{{ (int) $set->discount_percent }}</span>%
                                        </span>
                                    @endif
                                </div>

                                @if ($set->hasItemImages())
                                    <ul class="grid grid-cols-3 gap-2 sm:grid-cols-4">
                                        @foreach ($set->items as $setItem)
                                            <li>
                                                <div class="relative">
                                                    <x-storefront.product-image
                                                        :product="$setItem->product"
                                                        conversion="thumb"
                                                        class="w-full aspect-square rounded-lg" />

                                                    @if ($setItem->quantity > 1)
                                                        <span class="numeric absolute bottom-1 end-1 rounded-full bg-naqsha-800/80 px-1.5 text-xs font-semibold text-white">
                                                            ×{{ $setItem->quantity }}
                                                        </span>
                                                    @endif
                                                </div>
                                                <p class="mt-1 truncate text-xs text-naqsha-800"
                                                   title="{{ $setItem->product->name }}">
                                                    {{ $setItem->product->name }}
                                                </p>
                                            </li>
                                        @endforeach
                                    </ul>
                                @else
                                    <ul class="space-y-1 text-sm text-naqsha-800">
                                        @foreach ($set->items as $setItem)
                                            <li class="flex items-center justify-between gap-2">
                                                <span>{{ $setItem->product->name }}</span>
                                                <span class="numeric text-naqsha-600">× {{ $setItem->quantity }}</span>
                                            </li>
                                        @endforeach
                                    </ul>
                                @endif

                                <div class="mt-auto pt-2">
                                    <button type="button" wire:click="applySet({{ $set->id }})"
                                            @disabled($applied)
                                            @class([
                                                'w-full rounded-xl px-4 py-2.5 font-semibold',
                                                'bg-emerald-600 text-white' => $applied,
                                                'bg-naqsha-600 text-white hover:bg-naqsha-700' => ! $applied,
                                            ])>
                                        {{ $applied
                                            ? __('naqsha.builder.set_applied')
                                            : __('naqsha.builder.accept_set') }}
                                    </button>
                                </div>
                            </article>
                        @endforeach
                    </div>
                </section>
            @endif

            {{-- Free picker --}}
            <section class="space-y-4">
                <header class="flex flex-wrap items-center justify-between gap-3">
                    <div>
                        <h2 class="text-xl font-bold">
                            {{ $this->sets->isNotEmpty()
                                ? __('naqsha.builder.or_pick_items')
                                : __('naqsha.builder.pick_items') }}
                        </h2>
                        <p class="text-sm text-naqsha-700">
                            {{ __('naqsha.builder.items_selected', [
                                'selected' => $this->usedCapacity,
                                'max' => $this->capacity,
                            ]) }}
                        </p>
                    </div>

                    @if ($this->selected !== [])
                        <button type="button" wire:click="clearSelection"
                                class="text-sm font-medium text-naqsha-700 underline">
                            {{ __('naqsha.builder.clear_selection') }}
                        </button>
                    @endif
                </header>

                <div class="h-2 w-full overflow-hidden rounded-full bg-naqsha-200">
                    <div class="h-full rounded-full bg-naqsha-600 transition-all"
                         style="width: {{ $this->capacity > 0 ? round($this->usedCapacity / $this->capacity * 100) : 0 }}%"></div>
                </div>

                <div class="grid gap-4 sm:grid-cols-2 xl:grid-cols-3">
                    @foreach ($this->items as $item)
                        @php
                            $chosen = $this->selected[$item->id] ?? 0;
                            $available = $this->availability[$item->id] ?? 0;
                            $soldOut = $available < $quantity;
                        @endphp

                        <article @class([
                            'flex gap-3 rounded-2xl border bg-white p-3 transition',
                            'border-naqsha-600 ring-1 ring-naqsha-600' => $chosen > 0,
                            'border-naqsha-200' => $chosen === 0,
                            'opacity-50' => $soldOut && $chosen === 0,
                        ])>
                            <x-storefront.product-image :product="$item" class="h-20 w-20 shrink-0 rounded-lg" />

                            <div class="flex min-w-0 flex-1 flex-col gap-1">
                                <h3 class="truncate text-sm font-semibold">{{ $item->name }}</h3>
                                <x-storefront.price :amount="$item->price" class="text-sm" />

                                @if ($item->min_order_qty)
                                    <p class="text-xs text-naqsha-600">
                                        {{ __('naqsha.catalog.min_order', ['count' => $item->min_order_qty]) }}
                                    </p>
                                @endif

                                <div class="mt-auto">
                                    @if ($soldOut && $chosen === 0)
                                        <span class="text-xs font-medium text-red-600">
                                            {{ __('naqsha.catalog.out_of_stock') }}
                                        </span>
                                    @elseif ($chosen > 0)
                                        <x-storefront.quantity-stepper
                                            :value="$chosen"
                                            :min="0"
                                            decrement="removeItem({{ $item->id }})"
                                            increment="addItem({{ $item->id }})" />
                                    @else
                                        <button type="button" wire:click="addItem({{ $item->id }})"
                                                @disabled($this->remainingCapacity <= 0)
                                                class="rounded-lg bg-naqsha-600 px-3 py-1.5 text-xs font-semibold text-white hover:bg-naqsha-700 disabled:opacity-40">
                                            {{ __('naqsha.common.add') }}
                                        </button>
                                    @endif
                                </div>
                            </div>
                        </article>
                    @endforeach
                </div>
            </section>
        </div>

        {{-- Summary --}}
        <aside class="lg:sticky lg:top-24 lg:self-start">
            <div class="space-y-4 rounded-2xl border border-naqsha-200 bg-white p-5">
                <h2 class="text-lg font-bold">{{ __('naqsha.checkout.summary') }}</h2>

                @if ($notice)
                    <p class="rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">{{ $notice }}</p>
                @endif

                <div class="flex items-center justify-between gap-3">
                    <span class="text-sm font-medium">{{ __('naqsha.common.quantity') }}</span>
                    <x-storefront.quantity-stepper
                        :value="$quantity"
                        :min="$can->minOrderQty()"
                        decrement="decrementQuantity"
                        increment="incrementQuantity" />
                </div>

                <p class="text-xs text-naqsha-600">{{ __('naqsha.builder.quantity_cascade') }}</p>

                <ul class="space-y-1 border-t border-naqsha-100 pt-3 text-sm">
                    <li class="flex justify-between gap-2">
                        <span>{{ $can->name }}</span>
                        <span class="numeric">× {{ $quantity }}</span>
                    </li>
                    @forelse ($this->selected as $productId => $perCan)
                        @php $item = $this->items->firstWhere('id', $productId); @endphp
                        @if ($item)
                            <li class="flex justify-between gap-2 text-naqsha-700">
                                <span class="truncate">{{ $item->name }}</span>
                                <span class="numeric">× {{ $perCan * $quantity }}</span>
                            </li>
                        @endif
                    @empty
                        <li class="text-naqsha-600">{{ __('naqsha.builder.nothing_inside_yet') }}</li>
                    @endforelse
                </ul>

                <dl class="space-y-1 border-t border-naqsha-100 pt-3 text-sm">
                    <div class="flex justify-between">
                        <dt>{{ __('naqsha.common.subtotal') }}</dt>
                        <dd><x-storefront.price :amount="$this->subtotal" /></dd>
                    </div>
                    @if ($this->discount > 0)
                        <div class="flex justify-between text-emerald-700">
                            <dt>{{ __('naqsha.common.discount') }}</dt>
                            <dd>− <x-storefront.price :amount="$this->discount" /></dd>
                        </div>
                    @endif
                    <div class="flex justify-between text-base font-bold">
                        <dt>{{ __('naqsha.common.total') }}</dt>
                        <dd><x-storefront.price :amount="$this->total" /></dd>
                    </div>
                </dl>

                @if ($this->source === SelectionSource::SetAccepted && $this->selectedSet)
                    <p class="rounded-lg bg-emerald-50 px-3 py-2 text-xs text-emerald-800">
                        {{ $this->selectedSet->name }} — {{ $this->source->label() }}
                    </p>
                @endif

                <button type="button" wire:click="done"
                        class="w-full rounded-xl bg-naqsha-600 px-4 py-3 font-semibold text-white hover:bg-naqsha-700">
                    {{ __('naqsha.builder.done') }}
                </button>

                <button type="button" wire:click="removeLine"
                        class="w-full text-sm text-red-600 hover:underline">
                    {{ __('naqsha.builder.remove_can') }}
                </button>
            </div>
        </aside>
    </div>
</div>
