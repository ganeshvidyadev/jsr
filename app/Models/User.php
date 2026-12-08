<?php

namespace App\Models;

// use Illuminate\Contracts\Auth\MustVerifyEmail;
use App\Enums\OperatorUserRole;
use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;
use Spatie\Permission\Traits\HasRoles;

#[Fillable(['name', 'email', 'password', 'operator_id', 'operator_role'])]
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
            'operator_role' => OperatorUserRole::class,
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

    public function assignedOperator(): BelongsTo
    {
        return $this->belongsTo(Operator::class, 'operator_id');
    }

    public function effectiveOperator(): ?Operator
    {
        return $this->assignedOperator ?? $this->operator;
    }

    public function effectiveOperatorId(): ?int
    {
        return $this->operator_id ?? $this->operator?->id;
    }

    public function belongsToOperator(Operator|int $operator): bool
    {
        $operatorId = $operator instanceof Operator ? $operator->id : $operator;

        if ($this->operator_id !== null && (int) $this->operator_id === (int) $operatorId) {
            return true;
        }

        return (int) ($this->operator?->id ?? 0) === (int) $operatorId;
    }

    public function operatorRoleLabel(): ?string
    {
        return $this->operator_role?->label();
    }

    public function bookings(): HasMany
    {
        return $this->hasMany(JsrBooking::class);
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
