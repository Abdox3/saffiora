@php
    use App\Support\Locale;
    $cartCount = app(\App\Services\Orders\Cart::class)->count();
    $locale = Locale::current();
@endphp

<header class="sticky top-0 z-40 border-b border-stone-200/80 bg-white/95 shadow-xs backdrop-blur-md transition-all">
    <nav class="mx-auto flex max-w-7xl items-center justify-between gap-4 px-4 py-3 sm:px-6 lg:px-8">
        {{-- Brand Logo & Name --}}
        <a href="{{ route('storefront.home') }}" class="group flex items-center gap-2.5 transition">
            <img src="{{ asset('images/saffiora.svg') }}" alt="{{ Locale::brand() }}" class="h-10 w-10 shrink-0 object-contain transition duration-300 group-hover:scale-105" />
            <div class="flex flex-col">
                <span class="text-2xl font-black tracking-tight text-stone-950 transition font-sans group-hover:text-amber-700">
                    {{ Locale::brand() }}
                </span>
                <span class="hidden text-[10px] font-semibold leading-tight text-amber-700/90 sm:block tracking-wide">
                    {{ __('naqsha.store.tagline') }}
                </span>
            </div>
        </a>

        {{-- Desktop Navigation Links (Laverne / Golden Scent Style) --}}
        <div class="hidden lg:flex items-center gap-1 text-xs font-semibold text-stone-700">
            @if (\App\Models\AppSetting::isCansEnabled())
                <a href="{{ route('storefront.home') }}#cans"
                   class="rounded-full px-4 py-2 hover:bg-stone-100 hover:text-stone-950 transition flex items-center gap-1.5">
                    <span>👑</span>
                    <span>{{ __('naqsha.catalog.cans_title') }}</span>
                </a>
            @endif

            <a href="{{ route('storefront.home') }}#products"
               class="rounded-full px-4 py-2 hover:bg-stone-100 hover:text-stone-950 transition flex items-center gap-1.5">
                <span>✨</span>
                <span>{{ \App\Models\AppSetting::isCansEnabled() ? __('naqsha.catalog.regular_products_title') : __('naqsha.store.collection_title') }}</span>
            </a>

            @if (\App\Models\AppSetting::isCansEnabled() && \App\Models\AppSetting::isCanItemsEnabled())
                <a href="{{ route('storefront.home') }}#items"
                   class="rounded-full px-4 py-2 hover:bg-stone-100 hover:text-stone-950 transition flex items-center gap-1.5">
                    <span>🍬</span>
                    <span>{{ __('naqsha.catalog.items_title') }}</span>
                </a>
            @endif
        </div>

        {{-- Actions: Cart, Auth, Language --}}
        <div class="flex items-center gap-2 sm:gap-3">
            {{-- Cart Button with Luxury Badge --}}
            <div x-data="{ count: {{ $cartCount }} }"
                 x-on:cart-updated.window="count = $event.detail.count">
                <a href="{{ route('storefront.cart') }}"
                   aria-label="{{ __('naqsha.nav.cart') }}"
                   class="group relative inline-flex items-center gap-2 rounded-full border border-stone-200 bg-stone-50/80 px-4 py-2 text-xs font-bold text-stone-900 shadow-xs hover:border-amber-400 hover:bg-amber-50/60 transition-all active:scale-95">
                    <svg class="h-4 w-4 text-stone-700 transition group-hover:scale-110 group-hover:text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M16 11V7a4 4 0 00-8 0v4M5 9h14l1 12H4L5 9z" />
                    </svg>
                    <span class="hidden sm:inline font-semibold">{{ __('naqsha.nav.cart') }}</span>
                    <span x-text="count"
                          :class="count > 0 ? 'bg-stone-900 text-amber-300 ring-2 ring-amber-400/40 font-bold' : 'bg-stone-200 text-stone-600 font-medium'"
                          class="numeric flex h-5 min-w-5 items-center justify-center rounded-full px-1.5 text-[11px] shadow-xs transition-all duration-300">
                        {{ $cartCount }}
                    </span>
                </a>
            </div>

            {{-- Auth Component (Login / Register / User Menu) --}}
            <livewire:storefront.header-auth />

            {{-- Luxury Language Dropdown --}}
            <div x-data="{ open: false }" class="relative inline-block text-start" @click.outside="open = false">
                <button type="button"
                        @click="open = !open"
                        class="inline-flex items-center gap-1.5 rounded-full border border-stone-200 bg-stone-50/90 px-3 py-1.5 text-xs font-semibold text-stone-800 shadow-xs hover:border-amber-400 hover:bg-white focus:outline-none focus:ring-2 focus:ring-amber-400/40 transition cursor-pointer"
                        aria-expanded="false"
                        aria-haspopup="true">
                    <svg class="h-3.5 w-3.5 text-amber-700" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M3.055 11H5a2 2 0 012 2v1a2 2 0 002 2 2 2 0 012 2v2.945M8 3.935V5.5A2.5 2.5 0 0010.5 8h.5a2 2 0 012 2 2 2 0 104 0 2 2 0 012-2h1.064M15 20.488V18a2 2 0 012-2h3.064M21 12a9 9 0 11-18 0 9 9 0 0118 0z" />
                    </svg>
                    <span>{{ config('naqsha.locales.'.Locale::current().'.flag', '') }}</span>
                    <span>{{ Locale::name(Locale::current()) }}</span>
                    <svg class="h-3 w-3 text-stone-400 transition-transform duration-200" :class="{ 'rotate-180': open }" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M19 9l-7 7-7-7" />
                    </svg>
                </button>

                <div x-show="open"
                     x-transition:enter="transition ease-out duration-150"
                     x-transition:enter-start="transform opacity-0 scale-95 -translate-y-1"
                     x-transition:enter-end="transform opacity-100 scale-100 translate-y-0"
                     x-transition:leave="transition ease-in duration-100"
                     x-transition:leave-start="transform opacity-100 scale-100 translate-y-0"
                     x-transition:leave-end="transform opacity-0 scale-95 -translate-y-1"
                     class="absolute {{ Locale::isRtl() ? 'left-0' : 'right-0' }} z-50 mt-2 w-40 origin-top-right rounded-2xl bg-white p-1.5 shadow-xl ring-1 ring-stone-900/5 border border-stone-200/80 backdrop-blur-md focus:outline-none"
                     style="display: none;">
                    <form method="POST" action="{{ route('locale.switch') }}" class="space-y-1">
                        @csrf
                        @foreach (config('naqsha.locales', []) as $code => $info)
                            @php $isActive = $code === Locale::current(); @endphp
                            <button type="submit"
                                    name="locale"
                                    value="{{ $code }}"
                                    class="w-full flex items-center justify-between rounded-xl px-3 py-2 text-xs font-semibold transition cursor-pointer {{ $isActive ? 'bg-amber-50/80 text-amber-900 font-bold' : 'text-stone-700 hover:bg-stone-50 hover:text-stone-950' }}">
                                <span class="flex items-center gap-2">
                                    <span class="text-sm leading-none">{{ $info['flag'] ?? '' }}</span>
                                    <span>{{ $info['native'] ?? $info['name'] }}</span>
                                </span>
                                @if ($isActive)
                                    <svg class="h-4 w-4 text-amber-600" fill="currentColor" viewBox="0 0 20 20">
                                        <path fill-rule="evenodd" d="M16.707 5.293a1 1 0 010 1.414l-8 8a1 1 0 01-1.414 0l-4-4a1 1 0 011.414-1.414L8 12.586l7.293-7.293a1 1 0 011.414 0z" clip-rule="evenodd" />
                                    </svg>
                                @endif
                            </button>
                        @endforeach
                    </form>
                </div>
            </div>
        </div>
    </nav>
</header>

