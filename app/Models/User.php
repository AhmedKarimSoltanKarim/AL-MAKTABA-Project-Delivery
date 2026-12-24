<?php

namespace App\Models;

use App\Enums\BorrowStatus;
use App\Enums\FineStatus;
use App\Enums\RoleType;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Concerns\HasUuids;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasManyThrough;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

// One table for every account type; role_type (visitor/member/librarian/admin) drives access control.
class User extends Authenticatable
{
    use HasFactory;
    use HasUuids;
    use Notifiable;

    /**
     * @var array<int, string>
     */
    protected $fillable = [
        'name',
        'email',
        'password',
        'phone',
        'address',
    ];

    /**
     * @var array<int, string>
     */
    protected $hidden = [
        'password',
        'remember_token',
    ];

    /**
     * @var array<string, string>
     */
    protected $casts = [
        'email_verified_at' => 'datetime',
        'password' => 'hashed',
        'role_type' => RoleType::class,
        'is_active' => 'boolean',
    ];

    /**
     * @var array<string, mixed>
     */
    protected $attributes = [
        'role_type' => 'visitor',
        'is_active' => true,
    ];

    public function borrowRecords(): HasMany
    {
        return $this->hasMany(BorrowRecord::class);
    }

    public function reservations(): HasMany
    {
        return $this->hasMany(Reservation::class);
    }

    public function fines(): HasManyThrough
    {
        return $this->hasManyThrough(Fine::class, BorrowRecord::class);
    }

    public function activeLoans(): HasMany
    {
        return $this->borrowRecords()->whereIn('status', BorrowStatus::active());
    }

    public function scopeRole(Builder $query, RoleType ...$roles): Builder
    {
        return $query->whereIn('role_type', array_map(fn (RoleType $r) => $r->value, $roles));
    }

    public function hasRole(RoleType|string ...$roles): bool
    {
        foreach ($roles as $role) {
            $value = $role instanceof RoleType ? $role->value : $role;
            if ($this->role_type?->value === $value) {
                return true;
            }
        }

        return false;
    }

    public function isAdmin(): bool
    {
        return $this->role_type === RoleType::Admin;
    }

    public function isLibrarian(): bool
    {
        return $this->role_type === RoleType::Librarian;
    }

    public function isMember(): bool
    {
        return $this->role_type === RoleType::Member;
    }

    public function isStaff(): bool
    {
        return (bool) $this->role_type?->isStaff();
    }

    // Borrowed something, or handled a loan/fine as staff. Such accounts are deactivated, never deleted.
    public function hasCirculationHistory(): bool
    {
        return $this->borrowRecords()->exists()
            || BorrowRecord::query()
                ->where('issued_by', $this->id)
                ->orWhere('received_by', $this->id)
                ->exists()
            || Fine::query()->where('settled_by', $this->id)->exists();
    }

    public function outstandingFineTotal(): float
    {
        return (float) $this->fines()->where('fines.status', FineStatus::Unpaid->value)->sum('fines.amount');
    }

    public static function generateMembershipNumber(): string
    {
        do {
            $number = 'MBR-' . now()->format('y') . '-' . str_pad((string) random_int(0, 999999), 6, '0', STR_PAD_LEFT);
        } while (static::where('membership_number', $number)->exists());

        return $number;
    }
}
