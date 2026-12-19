@php
    use App\Support\Locale;
    $locale = Locale::current();
@endphp

<div class="space-y-10">
    {{-- Breadcrumbs --}}
    <nav class="flex items-center gap-2 text-xs font-semibold text-stone-500">
        <a href="{{ route('storefront.home') }}" class="hover:text-amber-700 transition">{{ __('naqsha.nav.home') }}</a>
        <span>/</span>
        <a href="{{ route('storefront.home') }}#products" class="hover:text-amber-700 transition">{{ \App\Models\AppSetting::isCansEnabled() ? __('naqsha.catalog.regular_products_title') : __('naqsha.store.collection_title') }}</a>
        <span>/</span>
        <span class="text-stone-900 font-bold truncate">{{ $product->name }}</span>
    </nav>

    <div class="grid gap-10 lg:grid-cols-2 items-start">
        {{-- Product Image & Gallery (Interactive with primary image & carousel swap) --}}
        <div>
            <x-storefront.product-gallery :product="$product" />
        </div>

        {{-- Product Details & Custom Fields Form --}}
        <div class="flex flex-col gap-6">
            <div class="space-y-3">
                @if ($product->tags && $product->tags->isNotEmpty())
                    <div class="flex flex-wrap gap-2">
                        @foreach ($product->tags as $tag)
                            <span class="inline-flex items-center rounded-full px-3 py-1 text-xs font-bold shadow-xs"
                                  style="background-color: {{ $tag->color }}15; color: {{ $tag->color }}; border: 1px solid {{ $tag->color }}35;">
                                {{ $tag->name }}
                            </span>
                        @endforeach
                    </div>
                @endif

                @if ($product->brand)
                    <p class="text-xs font-bold uppercase tracking-[0.2em] text-amber-700">{{ $product->brand }}</p>
                @endif
                <h1 class="text-2xl sm:text-4xl font-extrabold text-stone-950 tracking-tight">{{ $product->name }}</h1>
                @if ($product->concentration || $product->gender)
                    <p class="text-sm text-stone-500">
                        {{ collect([$product->concentration?->label(), $product->gender?->label()])->filter()->join(' · ') }}
                    </p>
                @endif

                @if ($product->description)
                    <p class="text-xs sm:text-sm text-stone-600 leading-relaxed">{{ $product->description }}</p>
                @endif
            </div>

            <div class="flex items-center gap-4 py-2 border-y border-stone-200/80">
                <x-storefront.price :amount="$this->unitPrice" class="text-3xl font-black text-stone-950" />
                <x-storefront.stock-badge :available="$this->available" :product="$product" />
            </div>

            @if ($product->minOrderQty() > 1)
                <p class="text-xs font-semibold text-amber-800 bg-amber-50 rounded-xl px-3.5 py-2 border border-amber-200/80">
                    ℹ️ {{ __('naqsha.catalog.min_order', ['count' => $product->minOrderQty()]) }}
                </p>
            @endif

            {{-- Scent pyramid --}}
            @if ($product->hasNotes())
                <section class="rounded-2xl border border-stone-200 bg-white p-5 shadow-2xs">
                    <h2 class="font-bold text-xs uppercase tracking-widest text-stone-500 mb-4">{{ __('naqsha.fragrance.notes_title') }}</h2>
                    <dl class="space-y-3">
                        @foreach (['top', 'heart', 'base'] as $layer)
                            @if ($notes = $product->noteList($layer))
                                <div class="grid grid-cols-[5rem_1fr] items-start gap-3">
                                    <dt class="pt-1 text-xs font-bold text-stone-900">{{ __('naqsha.fragrance.notes.'.$layer) }}</dt>
                                    <dd class="flex flex-wrap gap-1.5">
                                        @foreach ($notes as $note)
                                            <span class="rounded-full bg-amber-50 border border-amber-200/70 px-3 py-1 text-xs text-amber-900">{{ $note }}</span>
                                        @endforeach
                                    </dd>
                                </div>
                            @endif
                        @endforeach
                    </dl>
                </section>
            @endif

            {{-- Specifications (Dimensions & Weight) --}}
            @if ($product->length || $product->width || $product->height || $product->weight)
                <div class="rounded-2xl border border-stone-200 bg-stone-50/70 p-5">
                    <h3 class="font-bold text-xs uppercase tracking-widest text-stone-500 mb-3">
                        {{ __('naqsha.filament.specifications') }}
                    </h3>
                    <div class="grid grid-cols-2 sm:grid-cols-4 gap-3 text-xs">
                        @if ($product->length)
                            <div class="rounded-xl bg-white p-3 border border-stone-200 shadow-2xs">
                                <span class="text-stone-400 block text-[11px]">{{ __('naqsha.filament.length') }}</span>
                                <span class="font-bold text-stone-900 mt-0.5 block">{{ $product->length }} cm</span>
                            </div>
                        @endif
                        @if ($product->width)
                            <div class="rounded-xl bg-white p-3 border border-stone-200 shadow-2xs">
                                <span class="text-stone-400 block text-[11px]">{{ __('naqsha.filament.width') }}</span>
                                <span class="font-bold text-stone-900 mt-0.5 block">{{ $product->width }} cm</span>
                            </div>
                        @endif
                        @if ($product->height)
                            <div class="rounded-xl bg-white p-3 border border-stone-200 shadow-2xs">
                                <span class="text-stone-400 block text-[11px]">{{ __('naqsha.filament.height') }}</span>
                                <span class="font-bold text-stone-900 mt-0.5 block">{{ $product->height }} cm</span>
                            </div>
                        @endif
                        @if ($product->weight)
                            <div class="rounded-xl bg-white p-3 border border-stone-200 shadow-2xs">
                                <span class="text-stone-400 block text-[11px]">{{ __('naqsha.filament.weight') }}</span>
                                <span class="font-bold text-stone-900 mt-0.5 block">{{ $product->weight }} g</span>
                            </div>
                        @endif
                    </div>
                </div>
            @endif

            {{-- Options & Variants (e.g. Colour, Size) --}}
            @if ($product->hasOptions())
                <div class="rounded-2xl border border-stone-200 bg-white p-5 space-y-4 shadow-2xs">
                    @foreach ($product->optionGroups() as $optionIndex => $opt)
                        <fieldset class="space-y-2">
                            <legend class="block text-xs font-bold text-stone-800 mb-2">{{ Locale::pick($opt['name_ar'], $opt['name_en']) }}</legend>
                            <div class="flex flex-wrap gap-2">
                                @foreach ($opt['values'] as $valueIndex => $val)
                                    @php $isSelected = (int) ($selectedOptions[$optionIndex] ?? 0) === $valueIndex; @endphp
                                    <button type="button"
                                            wire:click="selectOption({{ $optionIndex }}, {{ $valueIndex }})"
                                            aria-pressed="{{ $isSelected ? 'true' : 'false' }}"
                                            class="rounded-xl px-4 py-2 text-xs font-bold border transition-all text-center {{ $isSelected ? 'border-stone-900 bg-stone-900 text-amber-300 shadow-sm' : 'border-stone-200 bg-stone-50 text-stone-800 hover:border-amber-400' }}">
                                        <span>{{ Locale::pick($val['value_ar'], $val['value_en']) }}</span>
                                        @if (($val['price_delta'] ?? 0) != 0)
                                            <span class="ms-1 text-[11px] font-semibold {{ $isSelected ? 'text-amber-200/90' : 'text-amber-700' }}" dir="ltr">
                                                ({{ $val['price_delta'] > 0 ? '+' : '−' }}{{ number_format(abs((float) $val['price_delta']), 0) }} {{ Locale::currencySymbol() }})
                                            </span>
                                        @endif
                                    </button>
                                @endforeach
                            </div>
                        </fieldset>
                    @endforeach
                </div>
            @endif

            {{-- Custom Fields --}}
            @if (!empty($product->custom_fields))
                <div class="rounded-2xl border border-amber-200/70 bg-amber-50/40 p-5 space-y-4">
                    <div>
                        <h3 class="font-bold text-stone-950 text-sm flex items-center gap-1.5">
                            <span>✨</span>
                            <span>{{ __('naqsha.catalog.custom_fields_title') }}</span>
                        </h3>
                        <p class="text-xs text-stone-500 mt-0.5">{{ __('naqsha.catalog.custom_fields_subtitle') }}</p>
                    </div>

                    @foreach ($product->custom_fields as $field)
                        @php
                            $key = $field['key'];
                            $label = Locale::isRtl() ? ($field['label_ar'] ?: $field['label_en']) : ($field['label_en'] ?: $field['label_ar']);
                            $placeholder = Locale::isRtl() ? ($field['placeholder_ar'] ?? '') : ($field['placeholder_en'] ?? '');
                            $type = $field['type'] ?? 'text';
                            $isRequired = !empty($field['required']);
                        @endphp
                        <div class="space-y-1.5">
                            <label class="block text-xs font-bold text-stone-800">
                                {{ $label }}
                                @if ($isRequired)
                                    <span class="text-red-500">*</span>
                                @else
                                    <span class="text-stone-400 text-[10px] font-normal">({{ __('naqsha.common.optional') }})</span>
                                @endif
                            </label>

                            @if ($type === 'textarea')
                                <textarea wire:model.defer="customValues.{{ $key }}"
                                          rows="3"
                                          placeholder="{{ $placeholder }}"
                                          class="w-full rounded-xl border border-stone-300 bg-white p-3 text-xs focus:border-amber-500 focus:outline-none shadow-2xs"></textarea>
                            @else
                                <input type="{{ $type === 'number' ? 'number' : 'text' }}"
                                       wire:model.defer="customValues.{{ $key }}"
                                       placeholder="{{ $placeholder }}"
                                       class="w-full rounded-xl border border-stone-300 bg-white px-3.5 py-2.5 text-xs focus:border-amber-500 focus:outline-none shadow-2xs" />
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif

            {{-- Notice / Errors --}}
            @if ($notice)
                <div class="rounded-xl bg-amber-50 p-3 text-xs text-amber-800 border border-amber-200">
                    {{ $notice }}
                </div>
            @endif

            {{-- Quantity & Add to Cart Action --}}
            <div class="space-y-4 rounded-3xl border border-stone-200 bg-white p-6 shadow-sm">
                <div class="flex items-center justify-between">
                    <span class="text-xs font-bold text-stone-700 uppercase tracking-wider">{{ __('naqsha.common.quantity') }}</span>
                    <div class="flex items-center gap-3">
                        <button type="button" wire:click="decrementQuantity"
                                class="grid h-10 w-10 place-items-center rounded-xl border border-stone-300 text-stone-800 hover:bg-stone-100 transition font-bold">
                            -
                        </button>
                        <span class="font-extrabold text-base min-w-[2rem] text-center text-stone-950">{{ $quantity }}</span>
                        <button type="button" wire:click="incrementQuantity"
                                class="grid h-10 w-10 place-items-center rounded-xl border border-stone-300 text-stone-800 hover:bg-stone-100 transition font-bold">
                            +
                        </button>
                    </div>
                </div>

                <div class="flex items-center justify-between pt-3 border-t border-stone-100">
                    <span class="text-xs text-stone-500">{{ __('naqsha.common.subtotal') }}:</span>
                    <x-storefront.price :amount="$this->subtotal" class="text-2xl font-black text-stone-950" />
                </div>

                <button type="button" wire:click="addToCart"
                        @disabled($this->available < 1)
                        class="w-full rounded-2xl bg-stone-900 py-4 text-xs font-extrabold text-amber-300 shadow-md hover:bg-amber-600 hover:text-white transition-all disabled:bg-stone-300 disabled:text-stone-500 disabled:cursor-not-allowed">
                    {{ $this->available > 0 ? __('naqsha.builder.add_to_cart') : __('naqsha.catalog.out_of_stock') }}
                </button>
            </div>
        </div>
    </div>

    {{-- Long Description (Custom HTML/CSS + Uploaded Images & Videos) --}}
    @php
        $longDescHtml = $product->sanitizedLongDescription();
        $descriptionMedia = $product->getMedia('description_media');
    @endphp
    @if ($longDescHtml !== '' || $descriptionMedia->isNotEmpty())
        <section class="mt-12 border-t border-stone-200 pt-10 space-y-6">
            <h2 class="text-xl sm:text-2xl font-extrabold text-stone-950">
                {{ __('naqsha.admin.products.details_heading') }}
            </h2>

            @if ($longDescHtml !== '')
                <div class="saffiora-long-description rounded-3xl border border-stone-200/80 bg-white p-6 sm:p-8 shadow-2xs overflow-x-auto [&_img]:max-w-full [&_img]:h-auto [&_img]:rounded-2xl [&_video]:max-w-full [&_video]:rounded-2xl [&_iframe]:max-w-full [&_iframe]:rounded-2xl">
                    {!! $longDescHtml !!}
                </div>
            @endif

            @if ($descriptionMedia->isNotEmpty())
                <div class="grid gap-6 {{ $descriptionMedia->count() > 1 ? 'md:grid-cols-2' : '' }}">
                    @foreach ($descriptionMedia as $media)
                        @php $isVideo = str_starts_with((string) $media->mime_type, 'video/'); @endphp
                        <div class="overflow-hidden rounded-3xl border border-stone-200/80 bg-stone-950/5 shadow-2xs">
                            @if ($isVideo)
                                <video
                                    controls
                                    playsinline
                                    preload="metadata"
                                    class="w-full max-h-[32rem] bg-black object-contain"
                                >
                                    <source src="{{ $media->getUrl() }}" type="{{ $media->mime_type }}">
                                </video>
                            @else
                                <img
                                    src="{{ $media->hasGeneratedConversion('full') ? $media->getUrl('full') : $media->getUrl() }}"
                                    alt="{{ $product->name }}"
                                    loading="lazy"
                                    class="w-full h-auto object-cover"
                                />
                            @endif
                        </div>
                    @endforeach
                </div>
            @endif
        </section>
    @endif

    {{-- Product Reviews Section --}}
    <section class="mt-14 border-t border-stone-200 pt-10 space-y-8">
        <div class="flex flex-wrap items-center justify-between gap-4">
            <div>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-950 flex items-center gap-2">
                    <span>⭐</span>
                    <span>{{ __('naqsha.reviews.title') }}</span>
                </h2>
                <div class="flex items-center gap-2 mt-1">
                    <div class="text-amber-500 text-base">
                        @for ($s = 1; $s <= 5; $s++)
                            <span>{{ $product->averageRating() >= $s ? '★' : ($product->averageRating() >= $s - 0.5 ? '★' : '☆') }}</span>
                        @endfor
                    </div>
                    <span class="text-xs font-bold text-stone-900">{{ $product->averageRating() }} / 5</span>
                    <span class="text-xs text-stone-500">({{ __('naqsha.reviews.based_on_reviews', ['count' => $product->reviewsCount()]) }})</span>
                </div>
            </div>
        </div>

        {{-- Review Submission Card (if eligible) --}}
        @if ($this->canReview)
            <div class="rounded-3xl border border-amber-300 bg-amber-50/50 p-6 space-y-4">
                <h3 class="font-extrabold text-sm text-stone-900">{{ __('naqsha.reviews.add_review') }}</h3>

                @if ($reviewSuccess)
                    <div class="rounded-xl bg-emerald-100 p-3 text-xs font-bold text-emerald-800 border border-emerald-300">
                        {{ $reviewSuccess }}
                    </div>
                @endif
                @if ($reviewError)
                    <div class="rounded-xl bg-red-100 p-3 text-xs font-bold text-red-800 border border-red-300">
                        {{ $reviewError }}
                    </div>
                @endif

                <form wire:submit.prevent="submitReview" class="space-y-3">
                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">{{ __('naqsha.reviews.rating') }}:</label>
                        <div class="flex items-center gap-2">
                            @for ($s = 1; $s <= 5; $s++)
                                <button type="button" wire:click="$set('reviewRating', {{ $s }})"
                                        class="text-2xl transition hover:scale-110 focus:outline-none {{ $reviewRating >= $s ? 'text-amber-400' : 'text-stone-300' }}">
                                    ★
                                </button>
                            @endfor
                            <span class="text-xs font-bold text-stone-600 mr-2">({{ $reviewRating }} {{ __('naqsha.reviews.out_of_5') }})</span>
                        </div>
                    </div>

                    <div>
                        <label class="block text-xs font-bold text-stone-700 mb-1">{{ __('naqsha.reviews.comment') }}:</label>
                        <textarea wire:model="reviewComment" rows="3"
                                  placeholder="{{ __('naqsha.reviews.comment') }}"
                                  class="w-full rounded-xl border border-stone-300 bg-white p-3 text-xs focus:ring-2 focus:ring-amber-500 focus:outline-none"></textarea>
                    </div>

                    <button type="submit"
                            class="rounded-xl bg-amber-600 px-5 py-2.5 text-xs font-bold text-white hover:bg-amber-700 transition">
                        {{ __('naqsha.reviews.submit') }}
                    </button>
                </form>
            </div>
        @endif

        {{-- Reviews List --}}
        <div class="space-y-4">
            @forelse ($product->approvedReviews as $rev)
                <div class="rounded-2xl border border-stone-200 bg-white p-5 space-y-2">
                    <div class="flex items-center justify-between">
                        <div class="flex items-center gap-2">
                            <span class="grid h-8 w-8 place-items-center rounded-full bg-amber-100 font-bold text-xs text-amber-800">
                                {{ mb_substr($rev->customer_name, 0, 1) }}
                            </span>
                            <span class="font-bold text-xs text-stone-900">{{ $rev->customer_name }}</span>
                        </div>
                        <span class="text-[11px] text-stone-400">{{ $rev->created_at->diffForHumans() }}</span>
                    </div>

                    <div class="flex items-center text-amber-500 text-sm">
                        @for ($s = 1; $s <= 5; $s++)
                            <span>{{ $rev->rating >= $s ? '★' : '☆' }}</span>
                        @endfor
                    </div>

                    @if ($rev->comment)
                        <p class="text-xs text-stone-700 leading-relaxed">{{ $rev->comment }}</p>
                    @endif
                </div>
            @empty
                <div class="rounded-2xl border border-dashed border-stone-200 p-8 text-center text-xs text-stone-500">
                    {{ __('naqsha.reviews.no_reviews_yet') }}
                </div>
            @endforelse
        </div>
    </section>
</div>

