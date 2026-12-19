@props(['available', 'product' => null, 'threshold' => null])

@php
    $showStockLeft = $product
        ? $product->shouldShowStockLeft()
        : \App\Models\AppSetting::isStockLeftVisible();
    $limit = $threshold ?? ($product
        ? $product->lowStockFireThreshold()
        : \App\Models\AppSetting::lowStockFireThreshold());
    $isUnlimited = $product ? (bool) ($product->is_unlimited_stock ?? false) : ($available >= 999999);

    if ($isUnlimited) {
        $label = __('naqsha.catalog.in_stock');
        $classes = 'bg-emerald-50 text-emerald-700 border border-emerald-200/80';
        $icon = null;
    } elseif ($available <= 0) {
        $label = __('naqsha.catalog.out_of_stock');
        $classes = 'bg-stone-100 text-stone-500 border border-stone-200';
        $icon = null;
    } elseif ($showStockLeft && $available <= $limit) {
        $label = \App\Support\Locale::formatRemainingStock($available);
        $classes = 'bg-gradient-to-r from-amber-500/15 to-rose-500/15 text-rose-700 border border-rose-300 font-bold shadow-2xs';
        $icon = '🔥';
    } else {
        $label = __('naqsha.catalog.in_stock');
        $classes = 'bg-emerald-50 text-emerald-700 border border-emerald-200/80';
        $icon = null;
    }
@endphp

<span {{ $attributes->class(['inline-flex items-center gap-1 rounded-full px-2.5 py-1 text-xs font-semibold backdrop-blur-xs', $classes]) }}>
    @if ($icon)
        <span class="inline-block">{{ $icon }}</span>
    @endif
    <span>{{ $label }}</span>
</span>
