@php
    $lat = $latitude ?? null;
    $lng = $longitude ?? null;
    $label = $title ?? __('naqsha.fulfillment.pin_location');
@endphp

@if ($lat !== null && $lng !== null)
    <div class="space-y-2">
        <div class="flex items-center justify-between gap-2">
            <span class="text-sm font-medium text-gray-950 dark:text-white">{{ $label }}</span>
            <a
                href="https://www.google.com/maps?q={{ $lat }},{{ $lng }}"
                target="_blank"
                rel="noopener noreferrer"
                class="inline-flex items-center gap-1.5 rounded-lg border border-amber-300/70 bg-amber-50 px-3 py-1 text-xs font-semibold text-amber-800 transition hover:bg-amber-100 dark:border-amber-500/30 dark:bg-amber-500/10 dark:text-amber-300"
            >
                <svg class="h-3.5 w-3.5" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M17.657 16.657L13.414 20.9a1.998 1.998 0 01-2.827 0l-4.244-4.243a8 8 0 1111.314 0z" />
                    <path stroke-linecap="round" stroke-linejoin="round" stroke-width="2" d="M15 11a3 3 0 11-6 0 3 3 0 016 0z" />
                </svg>
                <span>{{ \App\Support\Locale::isRtl() ? 'فتح في خرائط غوغل' : 'Open in Google Maps' }}</span>
            </a>
        </div>
        <div class="overflow-hidden rounded-xl border border-gray-200 shadow-2xs dark:border-white/10">
            <iframe
                title="{{ $label }}"
                src="https://maps.google.com/maps?q={{ $lat }},{{ $lng }}&z=15&output=embed"
                class="h-64 w-full border-0"
                loading="lazy"
                referrerpolicy="no-referrer-when-downgrade"
                allowfullscreen
            ></iframe>
        </div>
    </div>
@endif
