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

    public static function make(string $key = 'last_30_days'): self
    {
        $now = CarbonImmutable::now();

        return match ($key) {
            'last_7_days' => new self($now->subDays(7)->startOfDay(), $now, $key),
            'last_90_days' => new self($now->subDays(90)->startOfDay(), $now, $key),
            'all_time' => new self(null, null, $key),
            default => new self($now->subDays(30)->startOfDay(), $now, 'last_30_days'),
        };
    }

    public static function options(): array
    {
        return [
            'last_7_days' => __('naqsha.admin.analytics.last_7_days'),
            'last_30_days' => __('naqsha.admin.analytics.last_30_days'),
            'last_90_days' => __('naqsha.admin.analytics.last_90_days'),
            'all_time' => __('naqsha.admin.analytics.all_time'),
        ];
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
        return "naqsha.analytics.{$metric}.{$this->key}";
    }
}
