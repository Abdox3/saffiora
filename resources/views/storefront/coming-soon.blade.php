@php
    use App\Support\Locale;
    use App\Support\Seo;

    $locale = Locale::current();
    $direction = Locale::direction();
    $otherLocale = $locale === 'ar' ? 'en' : 'ar';
    $brand = Locale::brand();
    $pageTitle = $brand.' — '.__('naqsha.coming_soon.badge');
    $description = __('naqsha.coming_soon.body');
    $ogImage = Seo::defaultImage();
    $whatsapp = config('naqsha.checkout.whatsapp_number');
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ $direction }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <title>{{ $pageTitle }}</title>
    <meta name="description" content="{{ $description }}">
    <meta name="theme-color" content="#0B0A09">
    <link rel="canonical" href="{{ url('/') }}">

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    <meta property="og:site_name" content="{{ $brand }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $pageTitle }}">
    <meta property="og:description" content="{{ $description }}">
    <meta property="og:url" content="{{ url('/') }}">
    <meta property="og:image" content="{{ $ogImage }}">
    <meta name="twitter:card" content="summary_large_image">
    <meta name="twitter:title" content="{{ $pageTitle }}">
    <meta name="twitter:description" content="{{ $description }}">
    <meta name="twitter:image" content="{{ $ogImage }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@300;400;500;600;700&family=Cormorant+Garamond:ital,wght@0,500;0,600;1,400&family=Plus+Jakarta+Sans:wght@400;500;600&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css', 'resources/js/app.js'])

    <style>
        @keyframes auraFloat {
            0%, 100% { transform: translate(-50%, -50%) scale(1); opacity: 0.45; }
            50% { transform: translate(-50%, -48%) scale(1.08); opacity: 0.68; }
        }
        @keyframes shimmerLine {
            0% { background-position: -200% center; }
            100% { background-position: 200% center; }
        }
        @keyframes fadeRise {
            from { opacity: 0; transform: translateY(18px); }
            to { opacity: 1; transform: translateY(0); }
        }
        .saffiora-aura {
            animation: auraFloat 9s ease-in-out infinite;
        }
        .saffiora-shimmer {
            background: linear-gradient(90deg, transparent, rgba(212, 175, 55, 0.75), transparent);
            background-size: 200% 100%;
            animation: shimmerLine 5s linear infinite;
        }
        .saffiora-rise {
            animation: fadeRise 0.9s cubic-bezier(0.22, 1, 0.36, 1) both;
        }
        .saffiora-rise-delay-1 { animation-delay: 0.14s; }
        .saffiora-rise-delay-2 { animation-delay: 0.28s; }
        .saffiora-rise-delay-3 { animation-delay: 0.42s; }
    </style>
</head>
<body class="relative min-h-screen overflow-x-hidden bg-[#0B0A09] text-stone-100 antialiased selection:bg-amber-400/20 selection:text-amber-200"
      style="background-color: #0B0A09; color: #f5f5f4; font-family: {{ $locale === 'ar' ? "'Alexandria', sans-serif" : "'Plus Jakarta Sans', sans-serif" }};">

    {{-- Ambient Haute-Parfumerie Radial Glow & Subtle Grain --}}
    <div class="pointer-events-none fixed inset-0 overflow-hidden" aria-hidden="true">
        <div class="saffiora-aura absolute left-1/2 top-1/2 h-[34rem] w-[34rem] rounded-full blur-3xl sm:h-[44rem] sm:w-[44rem]"
             style="background: radial-gradient(circle, rgba(212,175,55,0.22) 0%, rgba(161,98,7,0.08) 45%, transparent 72%);"></div>
        <div class="absolute inset-x-0 top-0 h-px bg-gradient-to-r from-transparent via-amber-400/35 to-transparent"></div>
        <div class="absolute inset-0 opacity-[0.035]"
             style="background-image: radial-gradient(rgba(255,255,255,0.9) 1px, transparent 1px); background-size: 28px 28px;"></div>
    </div>

    <div class="relative z-10 mx-auto flex min-h-screen max-w-5xl flex-col justify-between px-6 py-7 sm:px-10 sm:py-10">
        {{-- Minimal Top Bar --}}
        <header class="flex items-center justify-between gap-4">
            <div class="inline-flex items-center gap-2 text-[11px] font-medium tracking-[0.22em] text-stone-400 uppercase">
                <span class="h-1.5 w-1.5 rounded-full bg-amber-400 shadow-[0_0_10px_rgba(251,191,36,0.9)]"></span>
                <span>{{ __('naqsha.coming_soon.location') }}</span>
            </div>

            <form method="POST" action="{{ route('locale.switch') }}">
                @csrf
                <input type="hidden" name="locale" value="{{ $otherLocale }}">
                <button type="submit"
                        class="cursor-pointer rounded-full border border-white/10 bg-white/[0.04] px-4 py-1.5 text-xs font-medium text-stone-200 backdrop-blur-md transition hover:border-amber-400/40 hover:bg-white/[0.08] hover:text-amber-200">
                    {{ $otherLocale === 'en' ? 'English' : 'العربية' }}
                </button>
            </form>
        </header>

        {{-- Centerpiece Hero --}}
        <main class="my-auto flex flex-col items-center py-14 text-center">
            {{-- Official Saffiora Vertical White Logo --}}
            <div class="saffiora-rise relative mb-9 flex items-center justify-center">
                <div class="absolute h-44 w-44 rounded-full bg-amber-400/10 blur-2xl"></div>
                <img src="{{ asset('images/brand/logo_v_white.svg') }}"
                     alt="{{ $brand }}"
                     class="relative h-36 w-auto drop-shadow-[0_12px_36px_rgba(0,0,0,0.65)] sm:h-44" />
            </div>

            {{-- Animated Coming Soon Pill --}}
            <div class="saffiora-rise saffiora-rise-delay-1 inline-flex items-center gap-2.5 rounded-full border border-amber-300/25 bg-amber-400/[0.07] px-4 py-1.5 text-xs font-semibold tracking-widest text-amber-200/95 backdrop-blur-md">
                <span class="relative flex h-2 w-2">
                    <span class="absolute inline-flex h-full w-full animate-ping rounded-full bg-amber-300 opacity-75"></span>
                    <span class="relative inline-flex h-2 w-2 rounded-full bg-amber-400"></span>
                </span>
                <span>{{ __('naqsha.coming_soon.badge') }}</span>
            </div>

            {{-- Editorial Headline --}}
            <h1 class="saffiora-rise saffiora-rise-delay-2 mt-7 max-w-2xl text-3xl font-semibold leading-tight tracking-tight text-white sm:text-5xl"
                @if ($locale === 'en') style="font-family: 'Cormorant Garamond', Georgia, serif; font-weight: 600;" @endif>
                {{ __('naqsha.coming_soon.headline') }}
            </h1>

            {{-- Shimmer Gold Hairline --}}
            <div class="saffiora-rise saffiora-rise-delay-2 saffiora-shimmer mt-6 h-px w-44"></div>

            {{-- Poetic Subcopy --}}
            <p class="saffiora-rise saffiora-rise-delay-2 mt-6 max-w-lg text-sm leading-relaxed text-stone-300/90 sm:text-base">
                {{ __('naqsha.coming_soon.body') }}
            </p>

            {{-- Luxury Pillars --}}
            <div class="saffiora-rise saffiora-rise-delay-3 mt-10 grid w-full max-w-xl grid-cols-1 gap-3 sm:grid-cols-3">
                @foreach ([
                    __('naqsha.coming_soon.pillar_1'),
                    __('naqsha.coming_soon.pillar_2'),
                    __('naqsha.coming_soon.pillar_3'),
                ] as $pillar)
                    <div class="rounded-2xl border border-white/[0.08] bg-white/[0.03] px-4 py-3.5 text-xs font-medium text-stone-200 backdrop-blur-md transition hover:border-amber-400/25 hover:bg-white/[0.05]">
                        <span class="mb-1.5 block text-amber-300/90">✦</span>
                        <span>{{ $pillar }}</span>
                    </div>
                @endforeach
            </div>

            @if (filled($whatsapp))
                <div class="saffiora-rise saffiora-rise-delay-3 mt-9">
                    <a href="https://wa.me/{{ preg_replace('/\D/', '', $whatsapp) }}"
                       target="_blank"
                       rel="noopener noreferrer"
                       class="inline-flex items-center gap-2.5 rounded-full border border-amber-300/35 bg-gradient-to-r from-amber-500/20 via-amber-400/15 to-amber-500/20 px-6 py-3 text-xs font-semibold text-amber-100 shadow-[0_0_30px_rgba(212,175,55,0.12)] transition hover:border-amber-300/70 hover:bg-amber-400/25">
                        <span>{{ __('naqsha.coming_soon.whatsapp_cta') }}</span>
                    </a>
                </div>
            @endif
        </main>

        {{-- Minimal Footer --}}
        <footer class="flex flex-col items-center justify-between gap-2 border-t border-white/[0.07] pt-6 text-[11px] text-stone-500 sm:flex-row">
            <span>© {{ date('Y') }} {{ $brand }} — {{ __('naqsha.store.rights') }}</span>
            @if (\App\Support\LegalDetails::isComplete())
                <a href="{{ route('legal.privacy') }}" class="text-stone-300 underline underline-offset-4 transition hover:text-amber-200">{{ __('legal.privacy.title') }}</a>
            @endif
            <span class="tracking-widest text-stone-400/80 uppercase">SAFFIORA.COM</span>
        </footer>
    </div>
</body>
</html>
