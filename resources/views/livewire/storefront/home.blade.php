@php
    use App\Support\Locale;
    $locale = Locale::current();
@endphp

<div class="space-y-16 sm:space-y-20">
    {{-- Hero Section (Laverne / Golden Scent Luxury Editorial) --}}
    <section class="relative overflow-hidden rounded-3xl bg-gradient-to-b from-[#18181b] via-[#202024] to-[#09090b] text-white p-8 sm:p-14 md:p-18 shadow-2xl border border-stone-800/80">
        {{-- Ambient Gold Glows --}}
        <div class="pointer-events-none absolute -top-24 -left-24 h-96 w-96 rounded-full bg-amber-500/15 blur-3xl"></div>
        <div class="pointer-events-none absolute -bottom-24 -right-24 h-96 w-96 rounded-full bg-amber-600/10 blur-3xl"></div>

        <div class="relative z-10 max-w-3xl mx-auto text-center space-y-6">
            <div class="inline-flex items-center gap-2 rounded-full border border-amber-500/30 bg-amber-500/10 px-4 py-1.5 text-xs font-semibold text-amber-300 backdrop-blur-md">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-400 animate-ping"></span>
                <span>✨ {{ __('naqsha.store.hero_badge') }}</span>
            </div>

            <h1 class="text-3xl sm:text-5xl md:text-6xl font-extrabold tracking-tight leading-tight text-white font-sans">
                @if ($this->cansEnabled)
                    {{ $locale === 'ar' ? 'فخامة الضيافة، تُصنع بكل إتقان' : 'Crafting The Pure Essence of Syrian Hospitality' }}
                @else
                    {{ __('naqsha.store.hero_title') }}
                @endif
            </h1>

            <p class="text-sm sm:text-base text-stone-300 leading-relaxed max-w-2xl mx-auto font-light">
                @if ($this->cansEnabled)
                    {{ $locale === 'ar' ? 'علب ضيافة استثنائية وهدايا مخصصة مصممة بأعلى معايير الإتقان لتخليد أبهى لحظاتكم ومناسباتكم الخاصة.' : 'Exceptional bespoke cans and personalized gifts, handcrafted with precision to elevate your unforgettable celebrations.' }}
                @else
                    {{ __('naqsha.store.hero_body') }}
                @endif
            </p>

            <div class="pt-4 flex flex-wrap items-center justify-center gap-4">
                @if ($this->cansEnabled && $this->cans->isNotEmpty())
                    <a href="#cans"
                       class="rounded-full bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-stone-950 font-bold px-8 py-3.5 text-xs sm:text-sm shadow-lg shadow-amber-500/20 hover:scale-105 transition-all">
                        {{ __('naqsha.catalog.cans_title') }}
                    </a>
                @endif

                @if ($this->hasRegularProducts)
                    <a href="#products"
                       class="rounded-full {{ $this->cansEnabled ? 'border border-stone-700 bg-stone-900/60 hover:bg-stone-800 text-white font-semibold' : 'bg-gradient-to-r from-amber-400 to-amber-500 hover:from-amber-300 hover:to-amber-400 text-stone-950 font-bold shadow-lg shadow-amber-500/20 hover:scale-105' }} px-7 py-3.5 text-xs sm:text-sm backdrop-blur-md transition-all">
                        {{ $this->cansEnabled ? __('naqsha.catalog.regular_products_title') : __('naqsha.store.hero_cta') }}
                    </a>
                @endif
            </div>
        </div>
    </section>

    {{-- Story Circles / Quick Category Jumps & Dynamic Category Filters --}}
    @if ($this->categories->isNotEmpty())
        <section class="flex flex-col items-center gap-3">
            <div class="flex items-center justify-center gap-2 overflow-x-auto max-w-full py-2 px-2 scrollbar-none">
                <button type="button"
                        wire:click="selectCategory(null)"
                        class="px-5 py-2 rounded-full text-xs font-bold transition-all cursor-pointer {{ $selectedCategory === null ? 'bg-amber-500 text-stone-950 shadow-md shadow-amber-500/20' : 'bg-stone-100 text-stone-700 hover:bg-stone-200 border border-stone-200' }}">
                    ✨ {{ __('naqsha.store.all') }}
                </button>
                @foreach ($this->categories as $category)
                    <button type="button"
                            wire:click="selectCategory('{{ $category->slug }}')"
                            class="px-5 py-2 rounded-full text-xs font-bold transition-all cursor-pointer whitespace-nowrap {{ $selectedCategory === $category->slug ? 'bg-amber-500 text-stone-950 shadow-md shadow-amber-500/20' : 'bg-stone-100 text-stone-700 hover:bg-stone-200 border border-stone-200' }}">
                        {{ $category->name }}
                        @if ($category->children->isNotEmpty())
                            <span class="opacity-75 text-[10px]">({{ $category->children->count() }})</span>
                        @endif
                    </button>
                @endforeach
            </div>

            @if ($this->currentCategory && $this->currentCategory->children->isNotEmpty())
                <div class="flex items-center justify-center gap-2 overflow-x-auto max-w-full py-1 px-2 scrollbar-none animate-fadeIn">
                    <span class="text-[11px] font-semibold text-stone-500">{{ __('naqsha.store.subcategories') }}</span>
                    @foreach ($this->currentCategory->children as $sub)
                        <button type="button"
                                wire:click="selectCategory('{{ $sub->slug }}')"
                                class="px-3.5 py-1 rounded-full text-[11px] font-medium transition-all cursor-pointer {{ $selectedCategory === $sub->slug ? 'bg-stone-900 text-amber-400' : 'bg-stone-50 text-stone-600 hover:bg-stone-100 border border-stone-200' }}">
                            {{ $sub->name }}
                        </button>
                    @endforeach
                </div>
            @endif
        </section>
    @else
        <section class="flex items-center justify-center gap-6 sm:gap-10 overflow-x-auto py-2 px-2 scrollbar-none">
            @if ($this->cansEnabled)
                <a href="#cans" class="group flex flex-col items-center gap-2.5 shrink-0 transition">
                    <div class="h-18 w-18 sm:h-20 sm:w-20 rounded-full p-0.5 bg-gradient-to-tr from-amber-500 via-amber-300 to-stone-300 shadow-md group-hover:scale-110 transition">
                        <div class="h-full w-full rounded-full bg-white flex items-center justify-center p-3 text-2xl shadow-inner">
                            👑
                        </div>
                    </div>
                    <span class="text-xs font-bold text-stone-800 group-hover:text-amber-700 transition">{{ __('naqsha.catalog.cans_title') }}</span>
                </a>
            @endif

            @if ($this->hasRegularProducts)
                <a href="#products" class="group flex flex-col items-center gap-2.5 shrink-0 transition">
                    <div class="h-18 w-18 sm:h-20 sm:w-20 rounded-full p-0.5 bg-gradient-to-tr from-amber-500 via-amber-300 to-stone-300 shadow-md group-hover:scale-110 transition">
                        <div class="h-full w-full rounded-full bg-white flex items-center justify-center p-3 text-2xl shadow-inner">
                            ✨
                        </div>
                    </div>
                    <span class="text-xs font-bold text-stone-800 group-hover:text-amber-700 transition">{{ $this->cansEnabled ? __('naqsha.catalog.regular_products_title') : __('naqsha.store.collection_title') }}</span>
                </a>
            @endif

            @if ($this->canItemsEnabled && $this->items->isNotEmpty())
                <a href="#items" class="group flex flex-col items-center gap-2.5 shrink-0 transition">
                    <div class="h-18 w-18 sm:h-20 sm:w-20 rounded-full p-0.5 bg-gradient-to-tr from-amber-500 via-amber-300 to-stone-300 shadow-md group-hover:scale-110 transition">
                        <div class="h-full w-full rounded-full bg-white flex items-center justify-center p-3 text-2xl shadow-inner">
                            🍬
                        </div>
                    </div>
                    <span class="text-xs font-bold text-stone-800 group-hover:text-amber-700 transition">{{ __('naqsha.catalog.items_title') }}</span>
                </a>
            @endif
        </section>
    @endif

    {{-- The Bespoke Experience (3-Step Luxury Guide) --}}
    @if ($this->cansEnabled)
        <section class="rounded-3xl border border-stone-200/80 bg-white p-6 sm:p-10 shadow-xs">
            <div class="text-center max-w-xl mx-auto mb-8">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-700">{{ $locale === 'ar' ? 'تجربة '.Locale::brand().' الاستثنائية' : 'THE '.strtoupper(Locale::brand()).' EXPERIENCE' }}</span>
                <h2 class="text-xl sm:text-2xl font-extrabold text-stone-900 mt-1">
                    {{ $locale === 'ar' ? 'كيف تصمم وتطلب علبتك الفاخرة؟' : 'How to craft your bespoke gift box' }}
                </h2>
            </div>

            <div class="grid grid-cols-1 md:grid-cols-3 gap-6">
                <div class="relative flex flex-col items-center text-center p-5 rounded-2xl bg-stone-50/70 border border-stone-100">
                    <div class="h-12 w-12 rounded-2xl bg-stone-900 text-amber-300 font-black text-lg flex items-center justify-center mb-4 shadow-sm">
                        01
                    </div>
                    <h3 class="font-bold text-sm text-stone-900 mb-1.5">{{ $locale === 'ar' ? 'اختيار العلبة الملكية' : 'Choose Your Can' }}</h3>
                    <p class="text-xs text-stone-500 leading-relaxed">{{ $locale === 'ar' ? 'اختر النمط، الخامة، والسعة المناسبة من تشكيلتنا الملكية الحصرية.' : 'Select the design, material, and capacity from our royal can collection.' }}</p>
                </div>

                <div class="relative flex flex-col items-center text-center p-5 rounded-2xl bg-stone-50/70 border border-stone-100">
                    <div class="h-12 w-12 rounded-2xl bg-stone-900 text-amber-300 font-black text-lg flex items-center justify-center mb-4 shadow-sm">
                        02
                    </div>
                    <h3 class="font-bold text-sm text-stone-900 mb-1.5">{{ $locale === 'ar' ? 'تنسيق محتويات الضيافة' : 'Curate Hospitality' }}</h3>
                    <p class="text-xs text-stone-500 leading-relaxed">{{ $locale === 'ar' ? 'نسّق أصناف الضيافة والحلويات الفاخرة أو اختر العلبة منفردة حسب رغبتك.' : 'Pick premium sweets and treats or order the standalone box.' }}</p>
                </div>

                <div class="relative flex flex-col items-center text-center p-5 rounded-2xl bg-stone-50/70 border border-stone-100">
                    <div class="h-12 w-12 rounded-2xl bg-stone-900 text-amber-300 font-black text-lg flex items-center justify-center mb-4 shadow-sm">
                        03
                    </div>
                    <h3 class="font-bold text-sm text-stone-900 mb-1.5">{{ $locale === 'ar' ? 'تغليف وإهداء فاخر' : 'Royal Packaging' }}</h3>
                    <p class="text-xs text-stone-500 leading-relaxed">{{ $locale === 'ar' ? 'تصلكم مغلفة بأرقى أشرطة الإهداء وتوصيل فوري لعنوانكم أو استلام من الفرع.' : 'Delivered in bespoke packaging directly to your doorstep across Syria.' }}</p>
                </div>
            </div>
        </section>
    @endif

    {{-- Cans Collection (Golden Scent Style Luxury Cards) --}}
    @if ($this->cansEnabled && $this->cans->isNotEmpty())
        <section id="cans" class="space-y-8 scroll-mt-24">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-stone-200/80 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-700">{{ $locale === 'ar' ? 'التشكيلة الرئيسية' : 'ROYAL CAN COLLECTION' }}</span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-stone-950 mt-1">{{ __('naqsha.catalog.cans_title') }}</h2>
                    <p class="text-xs sm:text-sm text-stone-500 mt-1">{{ __('naqsha.catalog.cans_subtitle') }}</p>
                </div>
                <span class="text-xs font-semibold text-stone-500 bg-stone-100 px-3 py-1.5 rounded-full self-start sm:self-auto">
                    {{ $this->cans->count() }} {{ $locale === 'ar' ? 'تصاميم متوفرة' : 'Designs Available' }}
                </span>
            </div>

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @forelse ($this->cans as $can)
                    @php $available = $this->availability[$can->id] ?? 0; @endphp
                    <article class="group flex flex-col overflow-hidden rounded-3xl border border-stone-200/90 bg-white shadow-2xs transition-all duration-300 hover:border-amber-400/80 hover:shadow-xl hover:-translate-y-1">
                        {{-- Product Image with 360 Spin Preview and Zoom --}}
                        <div class="relative overflow-hidden bg-stone-50">
                            <x-storefront.product-image :product="$can" prefer-spin class="w-full aspect-4/3 object-cover transition duration-500 group-hover:scale-105" />

                            {{-- 360 Spin Badge if Available --}}
                            @if ($can->frames_360 && count($can->frames_360) > 0)
                                <div class="absolute top-3 start-3 rounded-full bg-stone-900/80 backdrop-blur-md px-2.5 py-1 text-[10px] font-bold text-amber-300 flex items-center gap-1 shadow-xs">
                                    <span>🔄 360°</span>
                                </div>
                            @endif

                            {{-- Tags / Badges --}}
                            @if ($can->tags && $can->tags->isNotEmpty())
                                <div class="absolute top-3 end-3 flex flex-col items-end gap-1.5">
                                    @foreach ($can->tags as $tag)
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold shadow-xs backdrop-blur-md"
                                              style="background-color: {{ $tag->color }}20; color: {{ $tag->color }}; border: 1px solid {{ $tag->color }}40;">
                                            {{ $tag->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        {{-- Product Info & Action --}}
                        <div class="flex flex-1 flex-col gap-3.5 p-6">
                            <div>
                                <h3 class="text-lg font-bold text-stone-900 group-hover:text-amber-700 transition">
                                    {{ $can->name }}
                                </h3>
                                <p class="text-xs text-stone-500 mt-1 flex items-center gap-2">
                                    <span>{{ __('naqsha.catalog.capacity', ['count' => $can->maxHospitalityItems()]) }}</span>
                                    @if ($can->canSpec?->material)
                                        <span>·</span>
                                        <span>{{ $can->canSpec->material }}</span>
                                    @endif
                                </p>
                            </div>

                            <div class="mt-auto pt-3 border-t border-stone-100 flex items-center justify-between gap-3">
                                <x-storefront.price :amount="$can->price" class="text-lg font-extrabold text-stone-950" />
                                <x-storefront.stock-badge :available="$available" :product="$can" />
                            </div>

                            <a href="{{ route('storefront.can', $can->slug) }}"
                               @class([
                                   'w-full rounded-2xl py-3 text-center text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5',
                                   'bg-stone-900 text-amber-300 hover:bg-amber-600 hover:text-white' => $available > 0,
                                   'cursor-not-allowed bg-stone-200 text-stone-400 pointer-events-none' => $available <= 0,
                               ])>
                                <span>{{ $available > 0 ? __('naqsha.common.continue') : __('naqsha.catalog.out_of_stock') }}</span>
                                @if ($available > 0)
                                    <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M14 5l7 7m0 0l-7 7m7-7H3"/></svg>
                                @endif
                            </a>
                        </div>
                    </article>
                @empty
                    <p class="text-stone-500 col-span-3 text-center py-12">{{ __('naqsha.common.empty') }}</p>
                @endforelse
            </div>
        </section>
    @endif

    {{-- The fragrance collection --}}
    @if ($this->hasRegularProducts)
        <section id="products" class="space-y-8 scroll-mt-24">
            <div class="flex flex-col sm:flex-row sm:items-end justify-between gap-4 border-b border-stone-200/80 pb-4">
                <div>
                    <span class="text-xs font-bold uppercase tracking-widest text-amber-700">
                        {{ $this->cansEnabled ? __('naqsha.builder.custom_fields') : __('naqsha.store.collection_badge') }}
                    </span>
                    <h2 class="text-2xl sm:text-3xl font-extrabold text-stone-950 mt-1">
                        {{ $this->cansEnabled ? __('naqsha.catalog.regular_products_title') : __('naqsha.store.collection_title') }}
                    </h2>
                    <p class="text-xs sm:text-sm text-stone-500 mt-1">
                        {{ $this->cansEnabled ? __('naqsha.catalog.regular_products_subtitle') : __('naqsha.store.collection_subtitle') }}
                    </p>
                </div>

                @if ($this->genderFilters !== [])
                    <nav aria-label="{{ __('naqsha.fragrance.gender_label') }}" class="flex flex-wrap gap-2">
                        <button type="button" wire:click="filterGender(null)" aria-pressed="{{ $gender === null ? 'true' : 'false' }}"
                                class="rounded-full px-4 py-1.5 text-xs font-bold border transition {{ $gender === null ? 'border-stone-900 bg-stone-900 text-amber-300' : 'border-stone-200 bg-white text-stone-700 hover:border-amber-400' }}">
                            {{ __('naqsha.fragrance.filters.all') }}
                        </button>
                        @foreach ($this->genderFilters as $option)
                            <button type="button" wire:click="filterGender('{{ $option->value }}')" aria-pressed="{{ $gender === $option->value ? 'true' : 'false' }}"
                                    class="rounded-full px-4 py-1.5 text-xs font-bold border transition {{ $gender === $option->value ? 'border-stone-900 bg-stone-900 text-amber-300' : 'border-stone-200 bg-white text-stone-700 hover:border-amber-400' }}">
                                {{ $option->label() }}
                            </button>
                        @endforeach
                    </nav>
                @endif
            </div>

            @if ($this->regularProducts->isEmpty())
                <p class="rounded-2xl border border-dashed border-stone-300 bg-white py-12 text-center text-sm text-stone-500">{{ __('naqsha.store.no_results') }}</p>
            @endif

            <div class="grid gap-6 sm:grid-cols-2 lg:grid-cols-3">
                @foreach ($this->regularProducts as $product)
                    @php $available = $this->availability[$product->id] ?? 0; @endphp
                    <article class="group flex flex-col overflow-hidden rounded-3xl border border-stone-200/90 bg-white shadow-2xs transition-all duration-300 hover:border-amber-400/80 hover:shadow-xl hover:-translate-y-1">
                        <div class="relative overflow-hidden bg-stone-50">
                            <a href="{{ route('storefront.product', $product->slug) }}" class="block">
                                <x-storefront.product-image :product="$product" class="w-full aspect-4/3 object-cover transition duration-500 group-hover:scale-105" />
                            </a>

                            @if (!empty($product->custom_fields))
                                <div class="absolute top-3 start-3 rounded-full bg-amber-500/90 backdrop-blur-md px-2.5 py-1 text-[10px] font-bold text-stone-950 shadow-xs">
                                    ✨ {{ __('naqsha.builder.custom_fields') }}
                                </div>
                            @endif

                            @if ($product->tags && $product->tags->isNotEmpty())
                                <div class="absolute top-3 end-3 flex flex-col items-end gap-1.5">
                                    @foreach ($product->tags as $tag)
                                        <span class="inline-flex items-center rounded-full px-2.5 py-0.5 text-[10px] font-bold shadow-xs backdrop-blur-md"
                                              style="background-color: {{ $tag->color }}20; color: {{ $tag->color }}; border: 1px solid {{ $tag->color }}40;">
                                            {{ $tag->name }}
                                        </span>
                                    @endforeach
                                </div>
                            @endif
                        </div>

                        <div class="flex flex-1 flex-col gap-3.5 p-6">
                            <div>
                                @if ($product->brand || $product->concentration)
                                    <p class="mb-1 text-[11px] font-bold uppercase tracking-wider text-amber-700">
                                        {{ collect([$product->brand, $product->concentration?->label()])->filter()->join(' · ') }}
                                    </p>
                                @endif
                                <a href="{{ route('storefront.product', $product->slug) }}" class="block group/title">
                                    <h3 class="text-lg font-bold text-stone-900 group-hover/title:text-amber-700 transition">
                                        {{ $product->name }}
                                    </h3>
                                </a>
                                @if ($product->description)
                                    <p class="mt-1 text-xs text-stone-500 line-clamp-2 leading-relaxed">{{ $product->description }}</p>
                                @endif
                            </div>

                            <div class="mt-auto pt-3 border-t border-stone-100 flex items-center justify-between gap-3">
                                <x-storefront.price :amount="$product->price" class="text-lg font-extrabold text-stone-950" />
                                <x-storefront.stock-badge :available="$available" :product="$product" />
                            </div>

                            <div class="flex items-center gap-2">
                                @if ($available > 0)
                                    <button type="button"
                                            wire:click="addToCart({{ $product->id }})"
                                            wire:loading.attr="disabled"
                                            @class([
                                                'flex-1 rounded-2xl py-3 text-center text-xs font-bold transition-all shadow-xs flex items-center justify-center gap-1.5 cursor-pointer active:scale-95',
                                                'bg-emerald-600 text-white shadow-emerald-500/20' => $this->justAddedId === $product->id,
                                                'bg-stone-900 text-amber-300 hover:bg-amber-600 hover:text-white' => $this->justAddedId !== $product->id,
                                            ])>
                                        <span wire:loading.remove wire:target="addToCart({{ $product->id }})">
                                            @if ($this->justAddedId === $product->id)
                                                <span class="flex items-center gap-1.5 font-bold">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M5 13l4 4L19 7" /></svg>
                                                    <span>{{ __('naqsha.builder.added_to_cart') }}</span>
                                                </span>
                                            @else
                                                <span class="flex items-center gap-1.5">
                                                    <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                                                    </svg>
                                                    <span>{{ $product->hasOptions() ? __('naqsha.store.choose_options') : __('naqsha.builder.add_to_cart') }}</span>
                                                </span>
                                            @endif
                                        </span>
                                        <span wire:loading wire:target="addToCart({{ $product->id }})" class="flex items-center gap-1.5">
                                            <svg class="animate-spin h-4 w-4 text-current" xmlns="http://www.w3.org/2000/svg" fill="none" viewBox="0 0 24 24">
                                                <circle class="opacity-25" cx="12" cy="12" r="10" stroke="currentColor" stroke-width="4"></circle>
                                                <path class="opacity-75" fill="currentColor" d="M4 12a8 8 0 018-8V0C5.373 0 0 5.373 0 12h4zm2 5.291A7.962 7.962 0 014 12H0c0 3.042 1.135 5.824 3 7.938l3-2.647z"></path>
                                            </svg>
                                            <span>{{ __('naqsha.common.loading') }}</span>
                                        </span>
                                    </button>

                                    <a href="{{ route('storefront.product', $product->slug) }}"
                                       title="{{ __('naqsha.common.continue') }}"
                                       class="rounded-2xl border border-stone-200 bg-stone-50/80 p-3 text-stone-700 hover:bg-amber-50 hover:text-amber-800 hover:border-amber-300 transition-all shadow-xs flex items-center justify-center">
                                        <svg class="h-4 w-4" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 12a3 3 0 11-6 0 3 3 0 016 0z" />
                                            <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M2.458 12C3.732 7.943 7.523 5 12 5c4.478 0 8.268 2.943 9.542 7-1.274 4.057-5.064 7-9.542 7-4.477 0-8.268-2.943-9.542-7z" />
                                        </svg>
                                    </a>
                                @else
                                    <button type="button" disabled
                                            class="w-full rounded-2xl py-3 text-center text-xs font-bold transition-all shadow-xs cursor-not-allowed bg-stone-200 text-stone-400">
                                        {{ __('naqsha.catalog.out_of_stock') }}
                                    </button>
                                @endif
                            </div>
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif

    {{-- Hospitality Items (Sweets & Treats) --}}
    @if ($this->canItemsEnabled && $this->items->isNotEmpty())
        <section id="items" class="space-y-6 scroll-mt-24">
            <div class="border-b border-stone-200/80 pb-4">
                <span class="text-xs font-bold uppercase tracking-widest text-amber-700">{{ $locale === 'ar' ? 'حلويات وضيافة' : 'HOSPITALITY SWEETS' }}</span>
                <h2 class="text-2xl font-extrabold text-stone-950 mt-1">{{ __('naqsha.catalog.items_title') }}</h2>
            </div>

            <div class="grid gap-4 grid-cols-2 sm:grid-cols-3 lg:grid-cols-4">
                @foreach ($this->items as $item)
                    <article class="group overflow-hidden rounded-2xl border border-stone-200/90 bg-white shadow-2xs hover:border-amber-400/60 transition">
                        <div class="overflow-hidden bg-stone-50">
                            <x-storefront.product-image :product="$item" class="w-full aspect-square object-cover transition duration-300 group-hover:scale-105" />
                        </div>
                        <div class="space-y-1.5 p-4">
                            <h3 class="text-xs font-bold text-stone-900 truncate">{{ $item->name }}</h3>
                            <x-storefront.price :amount="$item->price" class="text-xs font-bold text-amber-800" />
                            @if ($item->min_order_qty)
                                <p class="text-[10px] text-stone-400">
                                    {{ __('naqsha.catalog.min_order', ['count' => $item->min_order_qty]) }}
                                </p>
                            @endif
                        </div>
                    </article>
                @endforeach
            </div>
        </section>
    @endif
</div>

