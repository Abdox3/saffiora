<?php

namespace App\Filament\Pages;

use App\Enums\ProductType;
use App\Models\AppSetting;
use App\Services\Analytics\AnalyticsQueries;
use App\Services\Analytics\DateRange;
use App\Support\Roles;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use UnitEnum;

/**
 * First-party Google Analytics–style traffic & e-commerce dashboard.
 */
class Analytics extends Page
{
    protected string $view = 'filament.pages.analytics';

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedChartBar;

    protected static ?int $navigationSort = 1;

    public string $range = 'last_30_days';

    public ?string $customFrom = null;

    public ?string $customTo = null;

    public function mount(): void
    {
        $this->customFrom = now()->subDays(29)->toDateString();
        $this->customTo = now()->toDateString();
    }

    public function setRange(string $range): void
    {
        if (! array_key_exists($range, DateRange::options())) {
            return;
        }

        $this->range = $range;
    }

    public function refreshAnalytics(): void
    {
        app(AnalyticsQueries::class)->flush();
    }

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
        $range = DateRange::make($this->range, $this->customFrom, $this->customTo);
        $cansEnabled = AppSetting::isCansEnabled();

        return [
            'activeRange' => $range,
            'rangeOptions' => DateRange::options(),
            'cansEnabled' => $cansEnabled,
            'traffic' => $queries->trafficOverview($range),
            'series' => $queries->trafficSeries($range),
            'sources' => $queries->trafficSources($range),
            'topPages' => $queries->topPages($range),
            'topClicks' => $queries->topClicks($range),
            'devices' => $queries->deviceBreakdown($range),
            'averages' => $queries->averages($range),
            'margin' => $queries->grossMargin($range),
            'bestPerfumes' => $queries->bestSelling(ProductType::Regular, $range),
            'bestCans' => $cansEnabled ? $queries->bestSelling(ProductType::Can, $range) : collect(),
            'bestItems' => $cansEnabled ? $queries->bestSelling(ProductType::HospitalityItem, $range) : collect(),
            'adoption' => $cansEnabled ? $queries->setAdoption($range) : [],
            'pairings' => $cansEnabled ? $queries->itemPairings($range) : collect(),
            'zones' => $queries->ordersByZone($range),
            'paymentSplit' => $queries->paymentSplit($range),
            'funnel' => $queries->funnel($range),
        ];
    }
}
