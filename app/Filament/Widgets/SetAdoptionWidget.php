<?php

namespace App\Filament\Widgets;

use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\DateRange;
use Filament\Widgets\ChartWidget;

/** Low adoption means the curated sets, or their defaults, are wrong. */
class SetAdoptionWidget extends ChartWidget
{
    protected static ?int $sort = 3;

    public function getHeading(): ?string
    {
        return __('naqsha.admin.analytics.set_adoption');
    }

    protected function getType(): string
    {
        return 'doughnut';
    }

    protected function getData(): array
    {
        $adoption = app(AnalyticsQueries::class)->setAdoption(DateRange::make('last_30_days'));

        return [
            'datasets' => [[
                'label' => __('naqsha.admin.analytics.set_adoption'),
                'data' => array_values(array_map(fn (array $row) => $row['count'], $adoption)),
                'backgroundColor' => ['#16a34a', '#f59e0b', '#64748b'],
            ]],
            'labels' => array_values(array_map(fn (array $row) => $row['label'], $adoption)),
        ];
    }
}
