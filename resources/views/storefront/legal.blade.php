@php
    use App\Support\Locale;
    use App\Support\Seo;

    $locale = Locale::current();
    $otherLocale = $locale === 'ar' ? 'en' : 'ar';
    $brand = Locale::brand();
    $content = trans("legal.{$page}");
    $routes = ['privacy' => 'legal.privacy', 'delete_account' => 'legal.delete-account'];
    $otherPage = $page === 'privacy' ? 'delete_account' : 'privacy';
    $isDraft = $missing !== [];
    $mailto = 'mailto:'.config('naqsha.legal.contact_email').'?'.http_build_query([
        'subject' => __('legal.delete_account.email_subject'),
        'body' => __('legal.delete_account.email_body'),
    ], '', '&', PHP_QUERY_RFC3986);
    $linkClass = 'font-medium text-naqsha-700 underline underline-offset-4 hover:text-naqsha-900';
@endphp
<!DOCTYPE html>
<html lang="{{ $locale }}" dir="{{ Locale::direction() }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <title>{{ $content['title'] }} — {{ $brand }}</title>
    <meta name="description" content="{{ $content['description'] }}">
    <meta name="robots" content="{{ $isDraft ? 'noindex, nofollow' : 'index, follow' }}">
    <meta name="theme-color" content="#faf8f5">
    <link rel="canonical" href="{{ route($routes[$page], $locale) }}">
    <link rel="alternate" hreflang="ar" href="{{ route($routes[$page], 'ar') }}">
    <link rel="alternate" hreflang="en" href="{{ route($routes[$page], 'en') }}">
    <link rel="alternate" hreflang="x-default" href="{{ route($routes[$page]) }}">

    <link rel="icon" type="image/svg+xml" href="{{ asset('images/brand/favicon.svg') }}">
    <link rel="icon" href="{{ asset('favicon.ico') }}" sizes="any">
    <link rel="apple-touch-icon" href="{{ asset('images/apple-touch-icon.png') }}">

    <meta property="og:site_name" content="{{ $brand }}">
    <meta property="og:type" content="website">
    <meta property="og:title" content="{{ $content['title'] }}">
    <meta property="og:description" content="{{ $content['description'] }}">
    <meta property="og:url" content="{{ route($routes[$page], $locale) }}">
    <meta property="og:image" content="{{ Seo::defaultImage() }}">

    <link rel="preconnect" href="https://fonts.googleapis.com">
    <link rel="preconnect" href="https://fonts.gstatic.com" crossorigin>
    <link href="https://fonts.googleapis.com/css2?family=Alexandria:wght@400;500;600;700&display=swap" rel="stylesheet">

    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-naqsha-50 text-stone-800">
    <div class="mx-auto max-w-2xl px-5 py-6 sm:px-8 sm:py-10">
        <header class="flex items-center justify-between gap-4 border-b border-naqsha-200 pb-5">
            <a href="{{ route('storefront.home') }}">
                <img src="{{ asset('images/brand/logo_h_black.svg') }}" alt="{{ $brand }}" width="463" height="199" class="h-12 w-auto">
            </a>
            <a href="{{ route($routes[$page], $otherLocale) }}" hreflang="{{ $otherLocale }}" lang="{{ $otherLocale }}"
               class="rounded-full border border-naqsha-300 px-4 py-2 text-sm font-medium text-stone-800 transition hover:border-naqsha-600">
                {{ Locale::name($otherLocale) }}
            </a>
        </header>

        <main class="py-9 leading-loose">
            @if ($isDraft)
                <p class="mb-8 rounded-lg border border-amber-400 bg-amber-100 px-4 py-3 text-sm leading-relaxed text-amber-950">
                    {{ __('legal.draft', ['missing' => implode(', ', $missing)]) }}
                </p>
            @endif

            <h1 class="text-3xl font-bold leading-snug text-balance text-stone-950 sm:text-4xl">{{ $content['title'] }}</h1>
            <p class="mt-3 text-sm text-stone-600">
                <x-storefront.legal-text :text="trans('legal.updated')" :$replacements />
            </p>
            <p class="mt-6 text-pretty"><x-storefront.legal-text :text="$content['intro']" :$replacements /></p>

            @foreach ($content['sections'] as $section)
                <h2 class="mt-10 text-xl font-semibold leading-snug text-balance text-stone-950">{{ $section['title'] }}</h2>

                @isset($section['body'])
                    <p class="mt-3 text-pretty"><x-storefront.legal-text :text="$section['body']" :$replacements /></p>
                @endisset

                @isset($section['items'])
                    <ul class="mt-3 list-disc space-y-2 ps-5 marker:text-naqsha-500">
                        @foreach ($section['items'] as $label => $text)
                            <li class="text-pretty"><strong class="font-semibold text-stone-950">{{ $label }}:</strong> <x-storefront.legal-text :$text :$replacements /></li>
                        @endforeach
                    </ul>
                @endisset

                @isset($section['list'])
                    <ul class="mt-3 list-disc space-y-2 ps-5 marker:text-naqsha-500">
                        @foreach ($section['list'] as $text)
                            <li class="text-pretty">{{ $text }}</li>
                        @endforeach
                    </ul>
                @endisset

                @isset($section['steps'])
                    <ol class="mt-3 list-decimal space-y-2 ps-6 marker:font-semibold marker:text-naqsha-700">
                        @foreach ($section['steps'] as $text)
                            <li class="text-pretty"><x-storefront.legal-text :$text :$replacements /></li>
                        @endforeach
                    </ol>
                @endisset

                @isset($section['after'])
                    <p class="mt-3 text-pretty">{{ $section['after'] }}</p>
                @endisset

                @if (isset($section['email_button']) && filled(config('naqsha.legal.contact_email')))
                    <p class="mt-5">
                        <a href="{{ $mailto }}"
                           class="inline-block rounded-full bg-stone-950 px-6 py-2.5 text-sm font-semibold text-white transition hover:bg-naqsha-800">
                            {{ $section['email_button'] }}
                        </a>
                    </p>
                @endif

                @isset($section['link'])
                    <p class="mt-3">
                        <a href="{{ route($routes[$section['link']], $locale) }}" class="{{ $linkClass }}">{{ trans("legal.{$section['link']}.title") }}</a>
                    </p>
                @endisset
            @endforeach
        </main>

        <footer class="flex flex-wrap items-center justify-between gap-3 border-t border-naqsha-200 pt-5 text-sm text-stone-600">
            <span>© {{ date('Y') }} {{ $brand }}</span>
            <a href="{{ route($routes[$otherPage], $locale) }}" class="{{ $linkClass }}">{{ trans("legal.{$otherPage}.title") }}</a>
        </footer>
    </div>
</body>
</html>
