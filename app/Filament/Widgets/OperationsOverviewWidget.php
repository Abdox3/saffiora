<?php

namespace App\Filament\Widgets;

use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\DateRange;
use App\Support\Locale;
use Filament\Widgets\StatsOverviewWidget;
use Filament\Widgets\StatsOverviewWidget\Stat;

class OperationsOverviewWidget extends StatsOverviewWidget
{
    protected ?string $heading = null;

    protected static ?int $sort = 1;

    protected function getStats(): array
    {
        $range = DateRange::make('last_30_days');
        $queries = app(AnalyticsQueries::class);
        $metrics = $queries->averages($range);
        $margin = $queries->grossMargin($range);
        $awaiting = Order::where('payment_status', PaymentStatus::Pending)->count();

        return [
            Stat::make(__('naqsha.admin.analytics.orders_count'), number_format($metrics['orders']))
                ->description(__('naqsha.admin.analytics.last_30_days'))
                ->color('primary'),
            Stat::make(__('naqsha.admin.analytics.revenue'), $this->money($metrics['revenue']))
                ->description(__('naqsha.admin.analytics.last_30_days'))
                ->color('info'),
            Stat::make(__('naqsha.admin.analytics.profit'), $this->money($margin['margin']))
                ->description(__('naqsha.admin.analytics.profit_margin_desc', [
                    'cost' => $this->money($margin['cogs']),
                    'percent' => $margin['margin_percent'],
                ]))
                ->color($margin['margin'] >= 0 ? 'success' : 'danger'),
            Stat::make(__('naqsha.admin.analytics.aov'), $this->money($metrics['aov']))
                ->description(__('naqsha.admin.analytics.last_30_days'))
                ->color('gray'),
            Stat::make(__('naqsha.order_status.pending_payment'), number_format($awaiting))
                ->description(__('naqsha.admin.orders.verify_payment'))
                ->color($awaiting > 0 ? 'warning' : 'gray'),
        ];
    }

    protected function money(float $value): string
    {
        return number_format($value, 0).' '.Locale::currencySymbol();
    }
}
