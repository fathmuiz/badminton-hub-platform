<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Hidden;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

#[Fillable(['name', 'email', 'phone', 'password', 'role', 'joined_at'])]
#[Hidden(['password', 'remember_token'])]
class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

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
            'role' => UserRole::class,
            'joined_at' => 'date',
        ];
    }

    /**
     * @return HasMany<Booking, $this>
     */
    public function bookings(): HasMany
    {
        return $this->hasMany(Booking::class);
    }

    public function isStaff(): bool
    {
        return $this->role instanceof UserRole && $this->role->isStaff();
    }

    /**
     * Transform user model for Blade & Alpine frontend consumption.
     *
     * @return array{id: int, name: string, email: string, phone: string, role: string, joinedAt: string, bookingCount: int}
     */
    public function toFrontendArray(?int $bookingCount = null): array
    {
        $roleValue = $this->role instanceof UserRole ? $this->role->value : (string) ($this->role ?? 'customer');
        $joined = $this->joined_at
            ? $this->joined_at->format('Y-m-d')
            : ($this->created_at ? $this->created_at->format('Y-m-d') : now('Asia/Jakarta')->format('Y-m-d'));

        return [
            'id' => $this->id,
            'name' => $this->name,
            'email' => $this->email,
            'phone' => $this->phone ?? '-',
            'role' => $roleValue,
            'joinedAt' => $joined,
            'bookingCount' => $bookingCount ?? (int) ($this->bookings_count ?? 0),
        ];
    }
}
