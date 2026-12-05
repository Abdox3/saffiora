@props(['amount'])

@php
    use App\Support\ShamCash;
    $account = ShamCash::account();
    $holder = ShamCash::accountName();
    $qr = ShamCash::qrUrl();
@endphp

<div {{ $attributes->class(['rounded-2xl border border-stone-200 bg-stone-50 p-4 space-y-3']) }}>
    <p class="text-xs font-bold text-stone-800">
        {{ __('naqsha.checkout.sham_cash_pay_to', ['amount' => number_format((float) $amount).' '.\App\Support\Locale::currencySymbol()]) }}
    </p>

    <div class="flex flex-col sm:flex-row gap-4 sm:items-center">
        @if ($account)
            <div class="flex-1 space-y-1" x-data="{ copied: false }">
                <div class="flex items-center gap-2 rounded-xl border border-stone-300 bg-white px-3 py-2">
                    <span dir="ltr" class="numeric flex-1 select-all font-mono text-sm font-bold tracking-wide text-stone-950">{{ $account }}</span>
                    <button type="button"
                            x-on:click="navigator.clipboard?.writeText(@js($account)).then(() => { copied = true; setTimeout(() => copied = false, 2000) })"
                            class="shrink-0 rounded-lg bg-stone-900 px-2.5 py-1 text-[11px] font-bold text-white hover:bg-stone-700">
                        <span x-show="! copied">{{ __('naqsha.checkout.copy') }}</span>
                        <span x-show="copied" x-cloak>{{ __('naqsha.checkout.copied') }} ✓</span>
                    </button>
                </div>
                @if ($holder)
                    <p class="text-[11px] text-stone-500">{{ __('naqsha.checkout.sham_cash_holder', ['name' => $holder]) }}</p>
                @endif
            </div>
        @endif

        @if ($qr)
            <figure class="shrink-0 text-center">
                <img src="{{ $qr }}" alt="Sham Cash QR" width="144" height="144" loading="lazy"
                     class="mx-auto h-36 w-36 rounded-xl border border-stone-200 bg-white object-contain p-1.5">
                <figcaption class="mt-1 text-[11px] text-stone-500">{{ __('naqsha.checkout.sham_cash_scan') }}</figcaption>
            </figure>
        @endif
    </div>

    <p class="text-[11px] text-stone-600">{{ __('naqsha.checkout.sham_cash_then') }}</p>
</div>
