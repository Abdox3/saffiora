<?php

namespace App\Models;

use App\Support\Roles;
use Database\Factories\UserFactory;
use Filament\Models\Contracts\FilamentUser;
use Filament\Panel;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'locale', 'is_active'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable implements FilamentUser
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, HasRoles, Notifiable;

    /**
     * Get the attributes that should be cast.
     *
     * @return array<string, string>
     */
    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'is_active' => 'boolean',
        ];
    }

    public function canAccessPanel(Panel $panel): bool
    {
        if (! $this->is_active) {
            return false;
        }

        if ($this->hasRole(Roles::DELIVERY_DRIVER) && ! $this->hasAnyRole([Roles::ADMIN, Roles::ORDER_MANAGER, Roles::PACKER])) {
            return false;
        }

        return true;
    }

    public function isDeliveryDriver(): bool
    {
        return $this->hasRole(Roles::DELIVERY_DRIVER);
    }

    public function assignedDeliveries(): HasMany
    {
        return $this->hasMany(Order::class, 'delivery_driver_id');
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(Roles::ADMIN);
    }

    public function cart(): HasOne
    {
        return $this->hasOne(UserCart::class);
    }

    public function orders(): HasMany
    {
        return $this->hasMany(Order::class);
    }
}
