@props(['product', 'conversion' => 'medium', 'preferSpin' => false])

@php
    $spin = $preferSpin ? $product->spinPreviewUrl() : null;

    $media = $product->getFirstMedia('primary_image') ?? $product->getFirstMedia('gallery');
    $url = $spin ?? ($media?->hasGeneratedConversion($conversion)
        ? $media->getUrl($conversion)
        : $media?->getUrl());
@endphp

{{-- Width is left to the caller: a base `w-full` here would collide with a fixed `w-20`
     from a call site, and with `shrink-0` the box could then never shrink back. --}}
<div {{ $attributes->class(['relative overflow-hidden bg-naqsha-100']) }}>
    @if ($url)
        {{-- A spin is already trimmed to its subject, so it is shown whole rather than
             cropped to the card's aspect ratio. --}}
        <img src="{{ $url }}" alt="{{ $product->name }}" loading="lazy"
             class="h-full w-full {{ $spin ? 'object-contain' : 'object-cover' }}">

        @if ($spin)
            <span class="absolute bottom-2 end-2 rounded-full bg-black/60 px-2 py-0.5 text-xs font-medium text-white">
                360°
            </span>
        @endif
    @else
        {{-- Placeholder until the product photography is shot. --}}
        <div class="grid h-full w-full place-items-center text-naqsha-300">
            <svg class="h-12 w-12" viewBox="0 0 24 24" fill="none" stroke="currentColor" stroke-width="1.5">
                <path d="M3 8h18v11a2 2 0 0 1-2 2H5a2 2 0 0 1-2-2V8Z" />
                <path d="M3 8 5 4h14l2 4" />
                <path d="M10 12h4" />
            </svg>
        </div>
    @endif
</div>
