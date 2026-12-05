@php
    use App\Enums\PaymentMethod;
    use App\Support\Locale;

    $money = fn ($value) => number_format((float) $value, 0).' '.Locale::currencySymbol();
    $localizedName = fn ($ar, $en) => Locale::current() === 'en' && filled($en) ? $en : $ar;
@endphp

<x-filament-panels::page>
    <div class="flex flex-wrap items-center justify-between gap-4">
        <x-filament::input.wrapper class="max-w-xs">
            <x-filament::input.select wire:model.live="range">
                @foreach ($rangeOptions as $value => $label)
                    <option value="{{ $value }}">{{ $label }}</option>
                @endforeach
            </x-filament::input.select>
        </x-filament::input.wrapper>
    </div>

    {{-- Headline numbers --}}
    <div class="grid gap-4 sm:grid-cols-2 lg:grid-cols-4">
        @foreach ([
            ['label' => __('naqsha.admin.analytics.orders_count'), 'value' => number_format($averages['orders'])],
            ['label' => __('naqsha.admin.analytics.revenue'), 'value' => $money($averages['revenue'])],
            ['label' => __('naqsha.admin.analytics.aov'), 'value' => $money($averages['aov'])],
            ['label' => __('naqsha.admin.analytics.avg_items_per_can'), 'value' => $averages['avg_items_per_can']],
        ] as $stat)
            <x-filament::section>
                <div class="text-sm text-gray-500">{{ $stat['label'] }}</div>
                <div class="mt-1 text-2xl font-bold">{{ $stat['value'] }}</div>
            </x-filament::section>
        @endforeach
    </div>

    {{-- Gross margin on goods; packaging, delivery and fees are not modelled here. --}}
    <x-filament::section :heading="__('naqsha.admin.analytics.margin')">
        <div class="grid gap-4 sm:grid-cols-4">
            @foreach ([
                ['label' => __('naqsha.admin.analytics.revenue'), 'value' => $money($margin['revenue'])],
                ['label' => __('naqsha.admin.analytics.cogs'), 'value' => $money($margin['cogs'])],
                ['label' => __('naqsha.admin.analytics.gross_margin'), 'value' => $money($margin['margin'])],
                ['label' => __('naqsha.admin.analytics.margin_percent'), 'value' => $margin['margin_percent'].'%'],
            ] as $stat)
                <div>
                    <div class="text-sm text-gray-500">{{ $stat['label'] }}</div>
                    <div class="mt-1 text-xl font-semibold">{{ $stat['value'] }}</div>
                </div>
            @endforeach
        </div>
        <p class="mt-3 text-xs text-gray-500">{{ __('naqsha.admin.analytics.margin_note') }}</p>
    </x-filament::section>

    <div class="grid gap-6 lg:grid-cols-2">
        {{-- Best sellers --}}
        @foreach ([
            ['heading' => __('naqsha.admin.analytics.best_selling_cans'), 'rows' => $bestCans],
            ['heading' => __('naqsha.admin.analytics.best_selling_items'), 'rows' => $bestItems],
        ] as $block)
            <x-filament::section :heading="$block['heading']">
                @if ($block['rows']->isEmpty())
                    <p class="text-sm text-gray-500">{{ __('naqsha.common.empty') }}</p>
                @else
                    <table class="w-full text-sm">
                        <thead class="text-gray-500">
                            <tr>
                                <th class="text-start font-medium">{{ __('naqsha.admin.products.label') }}</th>
                                <th class="text-end font-medium">{{ __('naqsha.admin.analytics.units') }}</th>
                                <th class="text-end font-medium">{{ __('naqsha.admin.analytics.revenue') }}</th>
                            </tr>
                        </thead>
                        <tbody>
                            @foreach ($block['rows'] as $row)
                                <tr class="border-t border-gray-100 dark:border-white/5">
                                    <td class="py-2">{{ $localizedName($row->name_ar, $row->name_en) }}</td>
                                    <td class="py-2 text-end">{{ number_format($row->units) }}</td>
                                    <td class="py-2 text-end">{{ $money($row->revenue) }}</td>
                                </tr>
                            @endforeach
                        </tbody>
                    </table>
                @endif
            </x-filament::section>
        @endforeach

        {{-- Set adoption: are the curated sets landing? --}}
        <x-filament::section :heading="__('naqsha.admin.analytics.set_adoption')">
            <div class="space-y-3">
                @foreach ($adoption as $row)
                    <div>
                        <div class="flex justify-between text-sm">
                            <span>{{ $row['label'] }}</span>
                            <span class="font-medium">{{ $row['share'] }}% ({{ $row['count'] }})</span>
                        </div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                            <div class="h-full rounded-full bg-primary-500" style="width: {{ $row['share'] }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>

        {{-- Pairing frequency: raw material for designing new sets --}}
        <x-filament::section :heading="__('naqsha.admin.analytics.pairing')">
            @if ($pairings->isEmpty())
                <p class="text-sm text-gray-500">{{ __('naqsha.common.empty') }}</p>
            @else
                <ul class="space-y-2 text-sm">
                    @foreach ($pairings as $pair)
                        <li class="flex items-center justify-between gap-2">
                            <span>
                                {{ $localizedName($pair->a_name_ar, $pair->a_name_en) }}
                                <span class="text-gray-400">+</span>
                                {{ $localizedName($pair->b_name_ar, $pair->b_name_en) }}
                            </span>
                            <span class="font-medium">{{ $pair->occurrences }}</span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </x-filament::section>

        {{-- Delivery zones: where a second zone would pay off --}}
        <x-filament::section :heading="__('naqsha.admin.analytics.zones')">
            @if ($zones->isEmpty())
                <p class="text-sm text-gray-500">{{ __('naqsha.common.empty') }}</p>
            @else
                <table class="w-full text-sm">
                    <tbody>
                        @foreach ($zones as $zone)
                            <tr class="border-t border-gray-100 first:border-0 dark:border-white/5">
                                <td class="py-2">{{ $localizedName($zone->area_name_ar, $zone->area_name_en) ?: '—' }}</td>
                                <td class="py-2 text-end">{{ number_format($zone->orders_count) }}</td>
                                <td class="py-2 text-end">{{ $money($zone->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>

        {{-- Payment split --}}
        <x-filament::section :heading="__('naqsha.admin.analytics.payment_split')">
            @if ($paymentSplit->isEmpty())
                <p class="text-sm text-gray-500">{{ __('naqsha.common.empty') }}</p>
            @else
                <table class="w-full text-sm">
                    <tbody>
                        @foreach ($paymentSplit as $row)
                            <tr class="border-t border-gray-100 first:border-0 dark:border-white/5">
                                <td class="py-2">{{ PaymentMethod::from($row->payment_method)->label() }}</td>
                                <td class="py-2 text-end">{{ number_format($row->orders_count) }}</td>
                                <td class="py-2 text-end">{{ $money($row->revenue) }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
        </x-filament::section>

        {{-- Funnel: where people abandon --}}
        <x-filament::section :heading="__('naqsha.admin.analytics.funnel')" class="lg:col-span-2">
            <div class="space-y-3">
                @php $peak = max(1, collect($funnel)->max('sessions')); @endphp
                @foreach ($funnel as $step)
                    <div>
                        <div class="flex justify-between text-sm">
                            <span>{{ $step['label'] }}</span>
                            <span class="font-medium">
                                {{ number_format($step['sessions']) }}
                                @if (! $loop->first && $step['drop_off'] > 0)
                                    <span class="text-danger-600">− {{ $step['drop_off'] }}%</span>
                                @endif
                            </span>
                        </div>
                        <div class="mt-1 h-2 w-full overflow-hidden rounded-full bg-gray-100 dark:bg-white/10">
                            <div class="h-full rounded-full bg-primary-500"
                                 style="width: {{ round($step['sessions'] / $peak * 100, 1) }}%"></div>
                        </div>
                    </div>
                @endforeach
            </div>
        </x-filament::section>
    </div>
</x-filament-panels::page>
