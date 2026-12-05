@props(['product'])

@php
    // Frames are normalized to a uniform square when the spin is generated, so the stored
    // file is already the right size to serve.
    $frames = $product->getMedia('frames_360')->map(fn ($media) => $media->getUrl())->values();
@endphp

@if ($frames->isNotEmpty())
    {{-- Frames are preloaded once and swapped on drag, so the spin stays smooth on a slow connection. --}}
    <div class="border-t border-naqsha-200 p-5"
         x-data="{
             frames: @js($frames),
             index: 0,
             dragging: false,
             startX: 0,
             move(clientX) {
                 if (! this.dragging) return;
                 const delta = clientX - this.startX;
                 if (Math.abs(delta) < 6) return;
                 this.index = (this.index + (delta > 0 ? 1 : -1) + this.frames.length) % this.frames.length;
                 this.startX = clientX;
             },
         }"
         x-init="frames.forEach((src) => { const img = new Image(); img.src = src; })">
        <div class="relative mx-auto aspect-square max-w-sm cursor-grab touch-pan-y select-none overflow-hidden rounded-xl bg-naqsha-100"
             x-on:pointerdown="dragging = true; startX = $event.clientX"
             x-on:pointermove="move($event.clientX)"
             x-on:pointerup.window="dragging = false"
             x-on:pointercancel.window="dragging = false">
            <template x-for="(src, i) in frames" :key="i">
                <img :src="src" :alt="@js($product->name)" class="absolute inset-0 h-full w-full object-contain"
                     x-show="index === i" draggable="false">
            </template>
        </div>
        <p class="mt-2 text-center text-xs text-naqsha-600">{{ __('naqsha.catalog.drag_to_rotate') }}</p>
    </div>
@endif
