<?php

namespace App\Services\Analytics;

use Carbon\CarbonImmutable;

class DateRange
{
    public function __construct(
        public readonly ?CarbonImmutable $from,
        public readonly ?CarbonImmutable $to,
        public readonly string $key,
    ) {}

    public static function make(string $key = 'last_30_days', ?string $customFrom = null, ?string $customTo = null): self
    {
        $now = CarbonImmutable::now();

        if ($key === 'custom') {
            $from = self::parseDate($customFrom)?->startOfDay() ?? $now->subDays(30)->startOfDay();
            $to = self::parseDate($customTo)?->endOfDay() ?? $now->endOfDay();

            if ($from->greaterThan($to)) {
                [$from, $to] = [$to->startOfDay(), $from->endOfDay()];
            }

            return new self($from, $to, 'custom');
        }

        return match ($key) {
            'last_7_days' => new self($now->subDays(6)->startOfDay(), $now->endOfDay(), $key),
            'last_90_days' => new self($now->subDays(89)->startOfDay(), $now->endOfDay(), $key),
            'last_year' => new self($now->subYear()->addDay()->startOfDay(), $now->endOfDay(), $key),
            'all_time' => new self(null, null, $key),
            default => new self($now->subDays(29)->startOfDay(), $now->endOfDay(), 'last_30_days'),
        };
    }

    public static function options(): array
    {
        return [
            'last_7_days' => __('naqsha.admin.analytics.last_7_days'),
            'last_30_days' => __('naqsha.admin.analytics.last_30_days'),
            'last_year' => __('naqsha.admin.analytics.last_year'),
            'all_time' => __('naqsha.admin.analytics.all_time'),
            'custom' => __('naqsha.admin.analytics.custom'),
        ];
    }

    public function previousPeriod(): ?self
    {
        if (! $this->from || ! $this->to) {
            return null;
        }

        $days = max(1, (int) $this->from->diffInDays($this->to) + 1);
        $prevTo = $this->from->subSecond();
        $prevFrom = $this->from->subDays($days)->startOfDay();

        return new self($prevFrom, $prevTo, $this->key.'.prev');
    }

    public function spanDays(): int
    {
        if (! $this->from || ! $this->to) {
            return 365;
        }

        return max(1, (int) $this->from->diffInDays($this->to) + 1);
    }

    public function apply($query, string $column = 'orders.created_at')
    {
        if ($this->from) {
            $query->where($column, '>=', $this->from);
        }

        if ($this->to) {
            $query->where($column, '<=', $this->to);
        }

        return $query;
    }

    public function cacheKey(string $metric): string
    {
        if ($this->key === 'custom' || str_ends_with($this->key, '.prev')) {
            $fromKey = $this->from?->format('Ymd') ?? 'none';
            $toKey = $this->to?->format('Ymd') ?? 'none';

            return "naqsha.analytics.{$metric}.{$this->key}.{$fromKey}_{$toKey}";
        }

        return "naqsha.analytics.{$metric}.{$this->key}";
    }

    protected static function parseDate(?string $date): ?CarbonImmutable
    {
        if (! filled($date)) {
            return null;
        }

        try {
            return CarbonImmutable::parse($date);
        } catch (\Throwable) {
            return null;
        }
    }
}
