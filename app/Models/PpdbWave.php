<?php

namespace App\Models;

use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class PpdbWave extends Model
{
    use HasFactory;

    protected $fillable = [
        'academic_year_id',
        'name',
        'start_date',
        'end_date',
        'is_active',
    ];

    protected function casts(): array
    {
        return [
            'start_date' => 'date',
            'end_date' => 'date',
            'is_active' => 'boolean',
        ];
    }

    public function academicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class);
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

    public function isOpen(): bool
    {
        $today = Carbon::today();
        return $this->is_active && $today->betweenIncluded($this->start_date, $this->end_date);
    }

    public function students(): HasMany
    {
        return $this->hasMany(Student::class);
    }

    public function scopeActive(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->where('is_active', true);
    }

    public function scopeOpen(\Illuminate\Database\Eloquent\Builder $query): void
    {
        $query->active()->whereDate('start_date', '<=', today())->whereDate('end_date', '>=', today());
    }
}
