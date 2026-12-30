<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\MassPrunable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class AnalyticsEvent extends Model
{
    use MassPrunable;

    protected $guarded = [];

    /**
     * Usage data past the period promised in the privacy policy. Both read the same
     * setting, so the policy and the cleanup cannot drift apart.
     */
    public function prunable(): Builder
    {
        $months = (int) config('naqsha.legal.usage_retention_months');

        return $months > 0
            ? static::query()->where('created_at', '<', now()->subMonthsNoOverflow($months))
            : static::query()->whereRaw('1 = 0');
    }

    protected function casts(): array
    {
        return [
            'properties' => 'array',
            'is_returning' => 'boolean',
        ];
    }

    public function order(): BelongsTo
    {
        return $this->belongsTo(Order::class);
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class);
    }

    public function recommendationSet(): BelongsTo
    {
        return $this->belongsTo(RecommendationSet::class);
    }
}
