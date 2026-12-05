<?php

namespace App\Filament\Pages;

use App\Enums\ProductType;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\DateRange;
use App\Support\Roles;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * Tier 1 operational analytics. Every number comes from an aggregation query against our own
 * tables, cached hourly — no separate analytics service is warranted at this volume.
 */
class Analytics extends Page
{
    protected string $view = 'filament.pages.analytics';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    public string $range = 'last_30_days';

    public static function getNavigationGroup(): string|UnitEnum|null
    {
        return __('naqsha.admin.groups.analytics');
    }

    public static function getNavigationLabel(): string
    {
        return __('naqsha.admin.analytics.title');
    }

    public function getTitle(): string
    {
        return __('naqsha.admin.analytics.title');
    }

    public static function canAccess(): bool
    {
        return auth()->user()?->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER]) ?? false;
    }

    public function getViewData(): array
    {
        $queries = app(AnalyticsQueries::class);
        $range = DateRange::make($this->range);

        return [
            'rangeOptions' => DateRange::options(),
            'averages' => $queries->averages($range),
            'margin' => $queries->grossMargin($range),
            'bestCans' => $queries->bestSelling(ProductType::Can, $range),
            'bestItems' => $queries->bestSelling(ProductType::HospitalityItem, $range),
            'adoption' => $queries->setAdoption($range),
            'pairings' => $queries->itemPairings($range),
            'zones' => $queries->ordersByZone($range),
            'paymentSplit' => $queries->paymentSplit($range),
            'funnel' => $queries->funnel($range),
        ];
    }
}
