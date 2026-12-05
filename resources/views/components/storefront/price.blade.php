@props(['amount', 'strikethrough' => false])

<span {{ $attributes->class(['font-semibold', 'text-naqsha-500 line-through' => $strikethrough]) }}>
    <span class="numeric">{{ number_format((float) $amount, 0) }}</span>
    <span class="text-xs font-normal">{{ \App\Support\Locale::currencySymbol() }}</span>
</span>
