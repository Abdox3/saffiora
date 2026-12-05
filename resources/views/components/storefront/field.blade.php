@props([
    'name',
    'label',
    'type' => 'text',
    'help' => null,
    'textarea' => false,
    'required' => false,
])

<div>
    <label for="{{ $name }}" class="mb-1 block text-sm font-medium">
        {{ $label }}
        @if ($required)
            <span class="text-red-600">*</span>
        @else
            <span class="text-xs font-normal text-naqsha-500">({{ __('naqsha.common.optional') }})</span>
        @endif
    </label>

    @if ($textarea)
        <textarea id="{{ $name }}" wire:model="{{ $name }}" rows="3"
                  {{ $attributes->class(['w-full rounded-xl border border-naqsha-300 bg-white px-3 py-2.5']) }}></textarea>
    @else
        <input id="{{ $name }}" type="{{ $type }}" wire:model="{{ $name }}"
               {{ $attributes->class(['w-full rounded-xl border border-naqsha-300 bg-white px-3 py-2.5']) }}>
    @endif

    @if ($help)
        <p class="mt-1 text-xs text-naqsha-600">{{ $help }}</p>
    @endif

    @error($name)
        <p class="mt-1 text-sm text-red-600">{{ $message }}</p>
    @enderror
</div>
