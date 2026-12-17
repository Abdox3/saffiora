@php
    $currency = config('naqsha.currency.code');
    $money = fn ($value) => number_format((float) $value, 0).' '.\App\Support\Locale::currencySymbol();
@endphp

<div class="fi-section-content space-y-4">
    @foreach ($order->canItems as $canItem)
        <div class="rounded-xl border border-gray-200 p-4 dark:border-white/10">
            <div class="flex flex-wrap items-center justify-between gap-2">
                <div class="font-semibold">
                    {{ $canItem->product_name }}
                    <span class="text-gray-500">× {{ $canItem->quantity }}</span>
                </div>
                <div class="flex items-center gap-2 text-sm">
                    @if ($canItem->selection_source)
                        <span class="fi-badge rounded-md bg-primary-50 px-2 py-1 text-primary-700 dark:bg-primary-400/10 dark:text-primary-400">
                            {{ $canItem->selection_source->label() }}
                        </span>
                    @endif
                    @if ($canItem->recommendationSet)
                        <span class="text-gray-500">{{ $canItem->recommendationSet->name }}</span>
                    @endif
                    <span class="font-medium">{{ $money($canItem->line_total) }}</span>
                </div>
            </div>

            @if (!empty($canItem->custom_fields))
                <div class="mt-2 rounded-lg bg-gray-50 p-2.5 text-xs dark:bg-white/5 space-y-1">
                    <span class="font-bold text-gray-700 dark:text-gray-300">{{ __('naqsha.admin.orders.custom_fields') }}:</span>
                    <ul class="list-disc list-inside space-y-0.5 text-gray-600 dark:text-gray-400">
                        @foreach ($canItem->custom_fields as $key => $val)
                            <li>
                                <span class="font-medium">{{ is_string($key) ? $key : '' }}:</span>
                                <span class="text-gray-900 dark:text-gray-100 font-semibold">{{ is_array($val) ? json_encode($val) : $val }}</span>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            @if ($canItem->hospitalityItems->isNotEmpty())
                <ul class="mt-3 space-y-1 border-t border-gray-100 pt-3 text-sm dark:border-white/5">
                    @foreach ($canItem->hospitalityItems as $item)
                        <li class="flex items-center justify-between gap-2">
                            <span>{{ $item->product_name }}</span>
                            <span class="text-gray-500">
                                × {{ $item->quantity }} — {{ $money($item->line_total) }}
                            </span>
                        </li>
                    @endforeach
                </ul>
            @endif
        </div>
    @endforeach

    <dl class="space-y-1 border-t border-gray-200 pt-4 text-sm dark:border-white/10">
        <div class="flex justify-between">
            <dt>{{ __('naqsha.common.subtotal') }}</dt>
            <dd>{{ $money($order->subtotal) }}</dd>
        </div>
        @if ((float) $order->discount_total > 0)
            <div class="flex justify-between text-success-600">
                <dt>{{ __('naqsha.common.discount') }}</dt>
                <dd>− {{ $money($order->discount_total) }}</dd>
            </div>
        @endif
        <div class="flex justify-between">
            <dt>{{ __('naqsha.common.delivery_fee') }}</dt>
            <dd>{{ $money($order->delivery_fee) }}</dd>
        </div>
        <div class="flex justify-between text-base font-semibold">
            <dt>{{ __('naqsha.common.total') }}</dt>
            <dd>{{ $money($order->total) }}</dd>
        </div>
        @php
            $orderCost = $order->costTotal();
            $orderProfit = $order->profitTotal();
        @endphp
        <div class="mt-2 flex justify-between border-t border-dashed border-gray-200 pt-2 text-xs text-gray-500 dark:border-white/10 dark:text-gray-400">
            <dt>{{ __('naqsha.admin.analytics.cogs') }}</dt>
            <dd>{{ $money($orderCost) }}</dd>
        </div>
        <div class="flex justify-between text-sm font-bold {{ $orderProfit >= 0 ? 'text-success-600 dark:text-success-400' : 'text-danger-600 dark:text-danger-400' }}">
            <dt>{{ __('naqsha.admin.analytics.profit') }}</dt>
            <dd>{{ $money($orderProfit) }}</dd>
        </div>
    </dl>
</div>
