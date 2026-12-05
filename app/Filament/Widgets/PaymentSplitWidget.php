<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentMethod;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\DateRange;
use Filament\Widgets\ChartWidget;

/** Useful for cash-flow planning and for deciding how much to invest in the Sham Cash flow. */
class PaymentSplitWidget extends ChartWidget
{
    protected static ?int $sort = 4;

    public function getHeading(): ?string
    {
        return __('naqsha.admin.analytics.payment_split');
    }

    protected function getType(): string
    {
        return 'pie';
    }

    protected function getData(): array
    {
        $rows = app(AnalyticsQueries::class)->paymentSplit(DateRange::make('last_30_days'));

        return [
            'datasets' => [[
                'label' => __('naqsha.admin.analytics.orders_count'),
                'data' => $rows->pluck('orders_count')->all(),
                'backgroundColor' => ['#0ea5e9', '#a855f7'],
            ]],
            'labels' => $rows->map(fn ($row) => PaymentMethod::tryFrom($row->payment_method)?->label() ?? (string) $row->payment_method)->all(),
        ];
    }
}
