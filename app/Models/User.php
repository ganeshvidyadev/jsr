<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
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
        ];
    }

    public function customer(): HasOne
    {
        return $this->hasOne(Customer::class);
    }

    public function operator(): HasOne
    {
        return $this->hasOne(Operator::class);
    }

    public function flightQuotations(): HasMany
    {
        return $this->hasMany(FlightQuotation::class);
    }

    public function packageBookings(): HasMany
    {
        return $this->hasMany(PackageBooking::class);
    }

    public function isSuperAdmin(): bool
    {
        return $this->hasRole(UserRole::SuperAdmin->value);
    }

    public function isAdmin(): bool
    {
        return $this->hasRole(UserRole::Admin->value) || $this->isSuperAdmin();
    }

    public function isSales(): bool
    {
        return $this->hasRole(UserRole::Sales->value);
    }

    public function isVendor(): bool
    {
        return $this->hasRole(UserRole::Operator->value);
    }

    public function isCustomer(): bool
    {
        return $this->hasRole(UserRole::Customer->value);
    }

    /**
     * Determine if this user can modify or change the password of a target user.
     * Rule: Only Super Admin can change password of Admin or Super Admin users.
     */
    public function canChangePasswordFor(User $target): bool
    {
        if ($this->id === $target->id) {
            return true;
        }

        if ($target->hasAnyRole([UserRole::SuperAdmin->value, UserRole::Admin->value])) {
            return $this->isSuperAdmin();
        }

        return $this->isAdmin() || $this->isSuperAdmin();
    }
}
