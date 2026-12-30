@php
     use App\Support\Locale;
     use App\Support\Seo;
     $locale = Locale::current();
     $direction = Locale::direction();
     $pageTitle = filled($title ?? null)
         ? $title.' — '.Locale::brand()
         : Locale::brand().' | '.__('naqsha.store.tagline');
     $pageDescription = $metaDescription ?? Seo::defaultDescription();
     $pageCanonical = $canonicalUrl ?? url()->current();
     $pageRobots = $robots ?? 'index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1';
     $pageOgType = $ogType ?? 'website';
     $pageOgImage = $ogImage ?? Seo::defaultImage();
     $pageOgImageAlt = $ogImageAlt ?? Locale::brand();
     $ogLocale = $locale === 'ar' ? 'ar_SY' : 'en_US';
     $ogLocaleAlternate = $locale === 'ar' ? 'en_US' : 'ar_SY';
     $schemas = $jsonLd ?? [];
 @endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $pageDescription }}">
    <meta name="robots" content="{{ $pageRobots }}">
    <meta name="theme-color" content="#12100E">
    <link rel="canonical" href="{{ $pageCanonical }}">

    {{-- Favicons & App Icons --}}
    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    {{-- Open Graph / Social Sharing --}}
    <meta property="og:site_name" content="{{ Locale::brand() }}">
    <meta property="og:type" content="{{ $pageOgType }}">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $pageDescription }}">
    <meta property="og:url" content="{{ $pageCanonical }}">
    <meta property="og:locale" content="{{ $ogLocale }}">
    <meta property="og:locale:alternate" content="{{ $ogLocaleAlternate }}">
    <meta property="og:image" content="{{ $pageOgImage }}">
    <meta property="og:image:alt" content="{{ $pageOgImageAlt }}">
    @if (! empty($productMeta))
        <meta property="product:price:amount" content="{{ $productMeta['price'] }}">
        <meta property="product:price:currency" content="{{ $productMeta['currency'] }}">
        <meta property="product:availability" content="{{ $productMeta['availability'] }}">
        <meta property="product:brand" content="{{ $productMeta['brand'] }}">
    @endif

    {{-- Twitter / X Card --}}
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $pageDescription }}">
    <meta name="twitter:image" content="{{ $pageOgImage }}">

    {{-- Structured Data (JSON-LD) --}}
    @foreach ($schemas as $schema)
        <script type="application/ld+json">{!! json_encode($schema, JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES) !!}</script>
    @endforeach

    {{-- Luxury Google Fonts: Alexandria & Plus Jakarta Sans --}}
    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@300;400;500;600;700;800&family=Plus+Jakarta+Sans:wght@400;500;600;700&display=swap" rel="stylesheet">

    @if (request()->routeIs('storefront.checkout'))
        <link rel="stylesheet" href="https://unpkg.com/leaflet@1.9.4/dist/leaflet.css" integrity="sha256-p4NxAoJBhIIN+hmNHrzRCf9tD/miZyoHS5obTRR9BMY=" crossorigin="" />
        <script src="https://unpkg.com/leaflet@1.9.4/dist/leaflet.js" integrity="sha256-20nQCchB9co0qIjJZRGuk2/Z9VM+kNiyxNV1lvTlZBo=" crossorigin=""></script>
    @endif
    @vite(['resources/css/app.css', 'resources/js/app.js'])
</head>
<body class="min-h-screen flex flex-col bg-[#faf8f5] text-stone-900 selection:bg-amber-100 selection:text-stone-900">
    {{-- Top Luxury Announcement Bar (Laverne / Golden Scent Style) --}}
    <aside aria-label="Announcement" class="bg-[#121212] text-stone-300 text-[11px] sm:text-xs py-2 px-4 border-b border-stone-800">
        <div class="mx-auto max-w-7xl flex items-center justify-between">
            <div class="flex items-center gap-2">
                <span class="inline-block h-1.5 w-1.5 rounded-full bg-amber-400 animate-pulse"></span>
                <span class="font-medium tracking-wide">
                    ✨ {{ __('naqsha.store.announcement') }}
                </span>
            </div>
            <div class="hidden sm:flex items-center gap-4 text-[11px] text-stone-400">
                @if (config('naqsha.checkout.whatsapp_number'))
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', config('naqsha.checkout.whatsapp_number')) }}" target="_blank"
                       class="hover:text-amber-400 transition flex items-center gap-1">
                        <span>{{ __('naqsha.store.whatsapp') }}</span>
                    </a>
                    <span>|</span>
                @endif
                <span class="text-amber-400 font-semibold">{{ \App\Support\ShamCash::isAvailable() ? __('naqsha.store.payments') : __('naqsha.payment_method.cash_on_delivery') }}</span>
            </div>
        </div>
    </aside>

    {{-- Main Luxury Navbar --}}
    <x-storefront.navbar />

    {{-- Main View Container --}}
    <main class="mx-auto w-full max-w-7xl px-4 sm:px-6 lg:px-8 py-8 flex-1">
        {{ $slot }}
    </main>

    {{-- High-End Noir & Gold Luxury Footer --}}
    <footer class="mt-20 bg-[#111111] text-stone-300 border-t border-stone-800">
        {{-- Luxury Brand Features Strip --}}
        <div class="border-b border-stone-800/80 bg-[#161616]">
            <div @class([
                'mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-8 grid gap-6 text-center sm:text-start',
                'grid-cols-2 md:grid-cols-4' => \App\Support\ShamCash::isAvailable(),
                'grid-cols-1 sm:grid-cols-3' => ! \App\Support\ShamCash::isAvailable(),
            ])>
                <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                    <div class="h-10 w-10 rounded-full bg-amber-500/10 border border-amber-500/20 flex items-center justify-center shrink-0 text-amber-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M5 3v4M3 5h4M6 17v4m-2-2h4m5-16l2.286 6.857L21 12l-5.714 2.143L13 21l-2.286-6.857L5 12l5.714-2.143L13 3z"/></svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider">{{ __('naqsha.store.features.curated_title') }}</h4>
                        <p class="text-[11px] text-stone-400 mt-0.5">{{ __('naqsha.store.features.curated_body') }}</p>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                    <div class="h-10 w-10 rounded-full bg-amber-500/10 border border-amber-500/20 flex items-center justify-center shrink-0 text-amber-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M12 8v4l3 3m6-3a9 9 0 11-18 0 9 9 0 0118 0z"/></svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider">{{ __('naqsha.store.features.delivery_title') }}</h4>
                    </div>
                </div>

                <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                    <div class="h-10 w-10 rounded-full bg-amber-500/10 border border-amber-500/20 flex items-center justify-center shrink-0 text-amber-400">
                        <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M9 12l2 2 4-4m5.618-4.016A11.955 11.955 0 0112 2.944a11.955 11.955 0 01-8.618 3.04A12.02 12.02 0 003 9c0 5.591 3.824 10.29 9 11.622 5.176-1.332 9-6.03 9-11.622 0-1.042-.133-2.052-.382-3.016z"/></svg>
                    </div>
                    <div>
                        <h4 class="text-xs font-bold text-white uppercase tracking-wider">{{ __('naqsha.store.features.cash_title') }}</h4>
                        <p class="text-[11px] text-stone-400 mt-0.5">{{ __('naqsha.store.features.cash_body') }}</p>
                    </div>
                </div>

                @if (\App\Support\ShamCash::isAvailable())
                    <div class="flex items-center gap-3.5 justify-center sm:justify-start">
                        <div class="h-10 w-10 rounded-full bg-amber-500/10 border border-amber-500/20 flex items-center justify-center shrink-0 text-amber-400">
                            <svg class="h-5 w-5" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M14 10h4.764a2 2 0 011.789 2.894l-3.5 7A2 2 0 0115.263 21h-4.017c-.163 0-.326-.02-.485-.06L7 20m7-10V5a2 2 0 00-2-2h-.095c-.5 0-.905.405-.905.905 0 .714-.211 1.412-.608 2.006L7 11v9m7-10h-2M7 20H5a2 2 0 01-2-2v-6a2 2 0 012-2h2.5"/></svg>
                        </div>
                        <div>
                            <h4 class="text-xs font-bold text-white uppercase tracking-wider">{{ __('naqsha.store.features.sham_title') }}</h4>
                            <p class="text-[11px] text-stone-400 mt-0.5">{{ __('naqsha.store.features.sham_body') }}</p>
                        </div>
                    </div>
                @endif
            </div>
        </div>

        {{-- Main Footer Columns --}}
        <div class="mx-auto max-w-7xl px-4 sm:px-6 lg:px-8 py-12 grid grid-cols-1 md:grid-cols-3 gap-8">
            <div class="space-y-4 md:col-span-1">
                <div class="flex items-center gap-2.5">
                    <img src="{{ asset('images/brand/logo_h_white.svg') }}" alt="{{ Locale::brand() }}" class="h-11 w-auto shrink-0 object-contain" />
                    <span class="sr-only">{{ Locale::brand() }}</span>
                </div>
                <p class="text-xs text-stone-400 leading-relaxed">
                    {{ __('naqsha.store.about') }}
                </p>
                <div class="pt-2 text-xs text-amber-400/90 font-medium">
                    📍 {{ \App\Support\StoreDetails::address() }}
                </div>
            </div>

            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">{{ __('naqsha.store.shop') }}</h4>
                <ul class="space-y-2.5 text-xs text-stone-400">
                    @if (\App\Models\AppSetting::isCansEnabled())
                        <li><a href="{{ route('storefront.home') }}#cans" class="hover:text-amber-400 transition">{{ __('naqsha.catalog.cans_title') }}</a></li>
                    @endif
                    <li><a href="{{ route('storefront.home') }}#products" class="hover:text-amber-400 transition">{{ __('naqsha.store.collection_title') }}</a></li>
                    @if (\App\Models\AppSetting::isCansEnabled() && \App\Models\AppSetting::isCanItemsEnabled())
                        <li><a href="{{ route('storefront.home') }}#items" class="hover:text-amber-400 transition">{{ __('naqsha.catalog.items_title') }}</a></li>
                    @endif
                    <li><a href="{{ route('storefront.cart') }}" class="hover:text-amber-400 transition">{{ __('naqsha.nav.cart') }}</a></li>
                </ul>
            </div>

            <div>
                <h4 class="text-xs font-bold text-white uppercase tracking-wider mb-4">{{ __('naqsha.store.care') }}</h4>
                <ul class="space-y-2.5 text-xs text-stone-400">
                    <li><a href="{{ route('storefront.home') }}" class="hover:text-amber-400 transition">{{ __('naqsha.nav.home') }}</a></li>
                    @if (config('naqsha.checkout.whatsapp_number'))
                        <li>
                            <a href="https://wa.me/{{ preg_replace('/\D/', '', config('naqsha.checkout.whatsapp_number')) }}" target="_blank"
                               class="hover:text-amber-400 transition flex items-center gap-1.5 text-emerald-400">
                                <span>{{ __('naqsha.store.whatsapp_label') }}</span>
                                <span class="numeric" dir="ltr">{{ config('naqsha.checkout.whatsapp_number') }}</span>
                            </a>
                        </li>
                    @endif
                    <li class="text-stone-500">{{ __('naqsha.store.hours', ['hours' => \App\Support\StoreDetails::hours()]) }}</li>
                </ul>
            </div>

        </div>

        {{-- Bottom Copyright Bar --}}
        <div class="border-t border-stone-800/60 py-6 text-center text-xs text-stone-500">
            <div class="mx-auto max-w-7xl px-4 flex flex-col sm:flex-row items-center justify-between gap-4">
                <p>© {{ date('Y') }} {{ Locale::brand() }}. {{ __('naqsha.store.rights') }}</p>
                @if (\App\Support\LegalDetails::isComplete())
                    <div class="flex items-center gap-4">
                        <a href="{{ route('legal.privacy') }}" class="hover:text-amber-400 transition">{{ __('legal.privacy.title') }}</a>
                        <a href="{{ route('legal.delete-account') }}" class="hover:text-amber-400 transition">{{ __('legal.delete_account.title') }}</a>
                    </div>
                @endif
                <a href="https://sharabati.dev"
                   target="_blank"
                   rel="noopener"
                   class="group inline-flex items-center gap-2 rounded-full border border-stone-800/80 bg-stone-900/70 px-3.5 py-1.5 text-[11px] font-medium text-stone-300 transition hover:border-amber-500/40 hover:text-white">
                    <img src="{{ asset('images/brand/sharabati-logo.webp') }}"
                         alt="Sharabati"
                         width="20"
                         height="20"
                         loading="lazy"
                         class="h-5 w-5 shrink-0 object-contain transition duration-300 group-hover:scale-110" />
                    <span>{{ __('naqsha.store.developed_by') }}</span>
                </a>
                <div class="flex items-center gap-3">
                    @foreach (\App\Enums\PaymentMethod::available() as $method)
                        <span class="rounded-md bg-stone-900 border border-stone-800 px-2 py-1 text-[10px] text-stone-400">{{ $method->label() }}</span>
                    @endforeach
                </div>
            </div>
        </div>
    </footer>

    <x-storefront.toast />

    @if (config('naqsha.analytics.enabled', true))
        <script>
            document.addEventListener('click', function (e) {
                const el = e.target && e.target.closest ? e.target.closest('a, button') : null;
                if (!el || el.hasAttribute('data-no-track')) return;
                const label = (el.getAttribute('data-track') || el.getAttribute('aria-label') || el.innerText || el.getAttribute('href') || '').trim().replace(/\s+/g, ' ').slice(0, 120);
                if (!label) return;
                const token = document.querySelector('meta[name="csrf-token"]')?.getAttribute('content');
                if (!token) return;
                const fd = new FormData();
                fd.append('_token', token);
                fd.append('target', label);
                fd.append('path', window.location.pathname || '/');
                if (el.tagName === 'A' && el.getAttribute('href')) {
                    fd.append('href', el.getAttribute('href').slice(0, 500));
                }
                if (navigator.sendBeacon) {
                    navigator.sendBeacon('{{ route('analytics.click') }}', fd);
                }
            }, { passive: true });
        </script>
    @endif
</body>
</html>

