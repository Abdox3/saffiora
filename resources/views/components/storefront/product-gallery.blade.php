@props(['product'])

@php
    $images = $product->allImages();
    $frames = $product->getMedia('frames_360')->map(fn ($media) => $media->getUrl())->values();
    $hasSpin = $frames->isNotEmpty();
    $spinPreview = $product->spinPreviewUrl();
@endphp

<div
    x-data="{
        mode: 'image', // 'image' or 'spin'
        activeIndex: 0,
        images: @js($images),
        frames: @js($frames),
        spinIndex: 0,
        dragging: false,
        startX: 0,

        selectImage(idx) {
            this.mode = 'image';
            this.activeIndex = idx;
        },

        selectSpin() {
            this.mode = 'spin';
        },

        prev() {
            if (this.mode === 'image') {
                this.activeIndex = (this.activeIndex - 1 + this.images.length) % this.images.length;
            }
        },

        next() {
            if (this.mode === 'image') {
                this.activeIndex = (this.activeIndex + 1) % this.images.length;
            }
        },

        moveSpin(clientX) {
            if (!this.dragging || this.frames.length === 0) return;
            const delta = clientX - this.startX;
            if (Math.abs(delta) < 6) return;
            this.spinIndex = (this.spinIndex + (delta > 0 ? 1 : -1) + this.frames.length) % this.frames.length;
            this.startX = clientX;
        }
    }"
    x-init="
        if (frames.length > 0) {
            frames.forEach((src) => { const img = new Image(); img.src = src; });
        }
    "
    class="space-y-4 select-none"
>
    {{-- Main Large Photo & 360 Display Container --}}
    <div class="relative overflow-hidden rounded-3xl border border-stone-200/90 bg-white p-3 sm:p-4 shadow-sm group">
        {{-- Standard Image View --}}
        <div x-show="mode === 'image'" class="relative aspect-square w-full flex items-center justify-center overflow-hidden rounded-2xl bg-stone-50/50">
            <template x-for="(img, idx) in images" :key="img.id || idx">
                <img
                    x-show="activeIndex === idx"
                    x-transition:enter="transition ease-out duration-300"
                    x-transition:enter-start="opacity-0 scale-95"
                    x-transition:enter-end="opacity-100 scale-100"
                    :src="img.medium || img.full || img.thumb"
                    :alt="@js($product->name)"
                    class="h-full w-full object-contain"
                />
            </template>

            @if ($images->isEmpty())
                <div class="flex h-full w-full items-center justify-center text-stone-400">
                    <svg class="h-16 w-16 opacity-40" fill="none" viewBox="0 0 24 24" stroke="currentColor">
                        <path stroke-linecap="round" stroke-linejoin="round" stroke-width="1.5" d="M4 16l4.586-4.586a2 2 0 012.828 0L16 16m-2-2l1.586-1.586a2 2 0 012.828 0L20 14m-6-6h.01M6 20h12a2 2 0 002-2V6a2 2 0 00-2-2H6a2 2 0 00-2 2v12a2 2 0 002 2z" />
                    </svg>
                </div>
            @endif

            {{-- Previous / Next Navigation Arrows --}}
            <template x-if="images.length > 1">
                <div class="absolute inset-x-3 inset-y-0 flex items-center justify-between pointer-events-none">
                    <button
                        type="button"
                        x-on:click="prev()"
                        class="pointer-events-auto h-10 w-10 rounded-full bg-white/90 hover:bg-white text-stone-800 shadow-md border border-stone-200/60 flex items-center justify-center transition-all hover:scale-110 active:scale-95 opacity-0 group-hover:opacity-100"
                        aria-label="Previous"
                    >
                        <svg class="h-5 w-5 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M15 19l-7-7 7-7"/></svg>
                    </button>
                    <button
                        type="button"
                        x-on:click="next()"
                        class="pointer-events-auto h-10 w-10 rounded-full bg-white/90 hover:bg-white text-stone-800 shadow-md border border-stone-200/60 flex items-center justify-center transition-all hover:scale-110 active:scale-95 opacity-0 group-hover:opacity-100"
                        aria-label="Next"
                    >
                        <svg class="h-5 w-5 rtl:rotate-180" fill="none" viewBox="0 0 24 24" stroke="currentColor"><path stroke-linecap="round" stroke-linejoin="round" stroke-width="2.5" d="M9 5l7 7-7 7"/></svg>
                    </button>
                </div>
            </template>

            {{-- Photo Counter Badge --}}
            <template x-if="images.length > 1">
                <div class="absolute bottom-3 end-3 rounded-full bg-stone-900/70 backdrop-blur-md px-2.5 py-1 text-[11px] font-bold text-white shadow-xs">
                    <span x-text="(activeIndex + 1) + ' / ' + images.length"></span>
                </div>
            </template>
        </div>

        {{-- 360 Interactive Spin View --}}
        @if ($hasSpin)
            <div
                x-show="mode === 'spin'"
                class="relative aspect-square w-full flex flex-col items-center justify-center overflow-hidden rounded-2xl bg-stone-950/5 cursor-grab touch-pan-y"
                x-on:pointerdown="dragging = true; startX = $event.clientX"
                x-on:pointermove="moveSpin($event.clientX)"
                x-on:pointerup.window="dragging = false"
                x-on:pointercancel.window="dragging = false"
            >
                <template x-for="(src, i) in frames" :key="i">
                    <img
                        :src="src"
                        :alt="@js($product->name)"
                        class="absolute inset-0 h-full w-full object-contain pointer-events-none"
                        x-show="spinIndex === i"
                        draggable="false"
                    />
                </template>

                <div class="absolute top-3 start-3 rounded-full bg-stone-900/80 backdrop-blur-md px-3 py-1 text-[11px] font-bold text-amber-300 flex items-center gap-1.5 shadow-sm">
                    <span class="animate-spin">🔄</span>
                    <span>{{ __('naqsha.catalog.view_360') }}</span>
                </div>

                <div class="absolute bottom-3 inset-x-0 text-center pointer-events-none">
                    <span class="inline-flex items-center gap-1.5 rounded-full bg-stone-900/80 backdrop-blur-md px-3 py-1 text-[11px] font-semibold text-white shadow-sm">
                        <span>👈</span>
                        <span>{{ __('naqsha.catalog.drag_to_rotate') }}</span>
                        <span>👉</span>
                    </span>
                </div>
            </div>
        @endif
    </div>

    {{-- Thumbnails Carousel Underneath --}}
    @if ($images->count() > 1 || $hasSpin)
        <div class="flex items-center gap-3 overflow-x-auto pb-2 scrollbar-thin px-0.5">
            {{-- All Product Images (Primary + Gallery) --}}
            @foreach ($images as $idx => $img)
                <button
                    type="button"
                    x-on:click="selectImage({{ $idx }})"
                    :class="mode === 'image' && activeIndex === {{ $idx }}
                        ? 'border-amber-500 ring-2 ring-amber-400/50 scale-105 shadow-md'
                        : 'border-stone-200/90 opacity-70 hover:opacity-100 hover:border-amber-300'"
                    class="relative h-18 w-18 shrink-0 rounded-2xl overflow-hidden border bg-white p-1 transition-all duration-200 cursor-pointer shadow-2xs"
                >
                    <img src="{{ $img['thumb'] }}" alt="" class="h-full w-full object-cover rounded-xl" />
                    @if ($img['is_primary'])
                        <span class="absolute bottom-1 end-1 rounded-full bg-amber-500/90 px-1 py-0.2 text-[8px] font-bold text-stone-950">
                            ★
                        </span>
                    @endif
                </button>
            @endforeach

            {{-- 360 Spin Thumbnail Button --}}
            @if ($hasSpin)
                <button
                    type="button"
                    x-on:click="selectSpin()"
                    :class="mode === 'spin'
                        ? 'border-amber-500 ring-2 ring-amber-400/50 scale-105 shadow-md bg-stone-900 text-amber-300'
                        : 'border-stone-200/90 bg-stone-900/90 text-amber-200/90 opacity-80 hover:opacity-100 hover:border-amber-300'"
                    class="relative h-18 w-18 shrink-0 rounded-2xl overflow-hidden border flex flex-col items-center justify-center p-1 transition-all duration-200 cursor-pointer shadow-2xs text-center"
                >
                    @if ($spinPreview)
                        <img src="{{ $spinPreview }}" alt="" class="h-full w-full object-cover rounded-xl opacity-60" />
                        <div class="absolute inset-0 flex flex-col items-center justify-center bg-black/40 text-amber-300 font-extrabold text-[10px]">
                            <span class="text-sm">🔄</span>
                            <span>360°</span>
                        </div>
                    @else
                        <span class="text-xl">🔄</span>
                        <span class="text-[10px] font-bold mt-0.5">360°</span>
                    @endif
                </button>
            @endif
        </div>
    @endif
</div>
