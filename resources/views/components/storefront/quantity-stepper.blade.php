@props([
    'value' => 1,
    'min' => 1,
    'max' => null,
    'decrement' => null,
    'increment' => null,
    'disabled' => false,
])

<div {{ $attributes->class(['inline-flex items-center rounded-xl border border-naqsha-300 bg-white']) }}>
    <button type="button"
            @if ($decrement) wire:click="{{ $decrement }}" @endif
            @disabled($disabled || $value <= $min)
            class="grid h-10 w-10 place-items-center text-lg font-bold text-naqsha-700 disabled:opacity-30"
            aria-label="{{ __('naqsha.common.remove') }}">−</button>

    <span class="numeric w-10 text-center font-semibold">{{ $value }}</span>

    <button type="button"
            @if ($increment) wire:click="{{ $increment }}" @endif
            @disabled($disabled || ($max !== null && $value >= $max))
            class="grid h-10 w-10 place-items-center text-lg font-bold text-naqsha-700 disabled:opacity-30"
            aria-label="{{ __('naqsha.common.add') }}">+</button>
</div>
