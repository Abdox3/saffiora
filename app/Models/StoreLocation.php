<?php

namespace App\Models;

use App\Models\Concerns\HasLocalizedAttributes;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Casts\Attribute;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class StoreLocation extends Model
{
    use HasLocalizedAttributes;

    protected $guarded = [];

    protected function casts(): array
    {
        return [
            'latitude' => 'float',
            'longitude' => 'float',
            'is_default' => 'boolean',
            'is_active' => 'boolean',
        ];
    }

    protected static function booted(): void
    {
        static::saved(function (StoreLocation $location): void {
            if ($location->is_default) {
                static::query()
                    ->where('id', '!=', $location->id)
                    ->where('is_default', true)
                    ->update(['is_default' => false]);
            }
        });
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }

    #[Scope]
    protected function active(Builder $query): void
    {
        $query->where('is_active', true);
    }

    protected function name(): Attribute
    {
        return Attribute::get(fn () => $this->localized('name'));
    }

    protected function city(): Attribute
    {
        return Attribute::get(fn () => $this->localized('city'));
    }

    protected function address(): Attribute
    {
        return Attribute::get(fn () => $this->localized('address'));
    }

    /**
     * Find the nearest active store location to the given coordinates,
     * falling back to the default active store location when coordinates are absent.
     */
    public static function nearestTo(?float $latitude, ?float $longitude): ?self
    {
        $locations = static::query()->active()->get();

        if ($locations->isEmpty()) {
            return null;
        }

        if ($latitude === null || $longitude === null) {
            return $locations->firstWhere('is_default', true) ?? $locations->first();
        }

        return $locations
            ->sortBy(fn (self $loc) => self::haversineKm($loc->latitude, $loc->longitude, $latitude, $longitude))
            ->first();
    }

    /**
     * Estimated road distance in kilometers from this pickup location to the target coordinates.
     * Uses Haversine great-circle distance multiplied by a 1.25 urban road factor.
     */
    public function expectedDistanceKmTo(?float $latitude, ?float $longitude): ?float
    {
        if ($latitude === null || $longitude === null || $this->latitude === null || $this->longitude === null) {
            return null;
        }

        $straightKm = self::haversineKm($this->latitude, $this->longitude, $latitude, $longitude);

        return round($straightKm * 1.25, 1);
    }

    public static function haversineKm(float $lat1, float $lon1, float $lat2, float $lon2): float
    {
        $earthRadiusKm = 6371.0;

        $dLat = deg2rad($lat2 - $lat1);
        $dLon = deg2rad($lon2 - $lon1);

        $a = sin($dLat / 2) ** 2
            + cos(deg2rad($lat1)) * cos(deg2rad($lat2)) * sin($dLon / 2) ** 2;

        $c = 2 * atan2(sqrt($a), sqrt(1 - $a));

        return $earthRadiusKm * $c;
    }
}
