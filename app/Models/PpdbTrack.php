<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpdbTrack extends Model
{
    use HasFactory;

    protected $fillable = [
        'name',
        'code',
        'requires_kip',
    ];

    protected function casts(): array
    {
        return [
            'requires_kip' => 'boolean',
        ];
    }

    public function quotas(): HasMany
    {
        return $this->hasMany(PpdbQuota::class);
    }

    public function sppTariffs(): HasMany
    {
        return $this->hasMany(SppTariff::class);
    }

    public function registrations(): HasMany
    {
        return $this->hasMany(PpdbRegistration::class);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }
}
