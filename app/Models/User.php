<?php

namespace App\Models;

use App\Enums\UserRole;
use Database\Factories\UserFactory;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Foundation\Auth\User as Authenticatable;
use Illuminate\Notifications\Notifiable;

class User extends Authenticatable
{
    /** @use HasFactory<UserFactory> */
    use HasFactory, Notifiable;

    protected $fillable = [
        'name',
        'email',
        'password',
        'role',
        'is_active',
        'avatar',
    ];

    protected $hidden = [
        'password',
        'remember_token',
    ];

    protected function casts(): array
    {
        return [
            'email_verified_at' => 'datetime',
            'password' => 'hashed',
            'role' => UserRole::class,
            'is_active' => 'boolean',
        ];
    }

    public function isSuperAdmin(): bool
    {
        return $this->role === UserRole::SUPERADMIN;
    }

    public function isAdmin(): bool
    {
        return $this->role === UserRole::ADMIN;
    }

    public function isGuru(): bool
    {
        return $this->role === UserRole::GURU;
    }

    public function isSiswa(): bool
    {
        return $this->role === UserRole::SISWA;
    }

    public function teacher(): HasOne
    {
        return $this->hasOne(Teacher::class);
    }

    public function ppdbRegistration(): HasOne
    {
        return $this->hasOne(PpdbRegistration::class);
    }

    public function student(): HasOne
    {
        return $this->hasOne(Student::class);
    }

    public function homeroomClassrooms(): HasMany
    {
        return $this->hasMany(Classroom::class, 'homeroom_teacher_id');
    }

    public function receivedPayments(): HasMany
    {
        return $this->hasMany(SppPayment::class, 'received_by');
    }

    public function announcements(): HasMany
    {
        return $this->hasMany(Announcement::class, 'author_id');
    }

    public function hasRole(UserRole|string $role): bool
    {
        return $this->role?->value === ($role instanceof UserRole ? $role->value : $role);
    }

    public function isActive(): bool
    {
        return (bool) $this->is_active;
    }

    public function decidedRegistrations(): HasMany
    {
        return $this->hasMany(PpdbRegistration::class, 'decided_by');
    }

    public function voidedPayments(): HasMany
    {
        return $this->hasMany(SppPayment::class, 'voided_by');
    }
}
