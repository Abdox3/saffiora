@php
    $items = $getRecord()->items;
@endphp

{{-- One row, sized to its contents, so a five-item set does not make the table
     row three times taller than every other one. --}}
<div class="flex w-max flex-nowrap items-center gap-1.5 py-1">
    @forelse ($items as $item)
        @php
            $media = $item->product?->getFirstMedia('gallery');
            $url = $media?->hasGeneratedConversion('thumb') ? $media->getUrl('thumb') : $media?->getUrl();
        @endphp

        <div class="relative" title="{{ $item->product?->name }}">
            @if ($url)
                <img src="{{ $url }}" alt="{{ $item->product?->name }}"
                     class="h-10 w-10 rounded-md object-cover ring-1 ring-gray-200 dark:ring-white/10">
            @else
                {{-- Not photographed yet: the initial still tells the items apart. --}}
                <div class="grid h-10 w-10 place-items-center rounded-md bg-gray-100 text-xs font-semibold text-gray-500 ring-1 ring-gray-200 dark:bg-white/5 dark:text-gray-400 dark:ring-white/10">
                    {{ mb_substr($item->product?->name ?? '?', 0, 1) }}
                </div>
            @endif

            @if ($item->quantity > 1)
                <span class="absolute -bottom-1 -end-1 rounded-full bg-gray-900 px-1 text-[10px] font-semibold text-white">
                    ×{{ $item->quantity }}
                </span>
            @endif
        </div>
    @empty
        <span class="text-sm text-gray-400">—</span>
    @endforelse
</div>
