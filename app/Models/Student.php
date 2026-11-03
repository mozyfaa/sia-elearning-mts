<?php

namespace App\Models;

use App\Enums\Gender;
use App\Enums\StudentStatus;
use Carbon\Carbon;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

class Student extends Model
{
    use HasFactory;

    protected $fillable = [
        'user_id',
        'ppdb_registration_id',
        'nis',
        'nisn',
        'nik',
        'full_name',
        'gender',
        'birth_place',
        'birth_date',
        'address',
        'phone',
        'father_name',
        'mother_name',
        'guardian_name',
        'guardian_phone',
        'classroom_id',
        'entry_academic_year_id',
        'ppdb_wave_id',
        'ppdb_track_id',
        'status',
    ];

    protected function casts(): array
    {
        return [
            'gender' => Gender::class,
            'status' => StudentStatus::class,
            'birth_date' => 'date',
        ];
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PpdbRegistration::class, 'ppdb_registration_id');
    }

    public function classroom(): BelongsTo
    {
        return $this->belongsTo(Classroom::class);
    }

    public function entryAcademicYear(): BelongsTo
    {
        return $this->belongsTo(AcademicYear::class, 'entry_academic_year_id');
    }

    public function wave(): BelongsTo
    {
        return $this->belongsTo(PpdbWave::class, 'ppdb_wave_id');
    }

    public function track(): BelongsTo
    {
        return $this->belongsTo(PpdbTrack::class, 'ppdb_track_id');
    }

    public function sppBills(): HasMany
    {
        return $this->hasMany(SppBill::class);
    }

    public function payments(): HasMany
    {
        return $this->hasMany(SppPayment::class);
    }

    public function isActive(): bool
    {
        return $this->status === StudentStatus::ACTIVE;
    }

    public function unpaidBills()
    {
        return $this->sppBills()->where('status', 'unpaid')->orderBy('year')->orderBy('month');
    }

    public function totalUnpaidAmount(): int
    {
        return (int) $this->sppBills()->where('status', 'unpaid')->sum('amount');
    }

    public function overdueBillsCount(): int
    {
        return $this->sppBills()
            ->where('status', 'unpaid')
            ->where('due_date', '<', Carbon::today())
            ->count();
    }
}
