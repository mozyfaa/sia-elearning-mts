<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Validation\ValidationException;

class PpdbExamAssignment extends Model
{
    protected $fillable = ['ppdb_registration_id', 'exam_version_id', 'assigned_at', 'assigned_by'];

    protected function casts(): array
    {
        return ['assigned_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        // A persisted assignment is a permanent anchor for the version snapshot.
        static::updating(function (): void {
            throw ValidationException::withMessages(['assignment' => 'Penugasan yang tersimpan tidak dapat diubah.']);
        });
        static::deleting(function (): void {
            throw ValidationException::withMessages(['assignment' => 'Penugasan yang tersimpan tidak dapat dihapus.']);
        });
    }

    public function registration(): BelongsTo
    {
        return $this->belongsTo(PpdbRegistration::class, 'ppdb_registration_id');
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PpdbExamVersion::class, 'exam_version_id');
    }

    public function assignedBy(): BelongsTo
    {
        return $this->belongsTo(User::class, 'assigned_by');
    }

    public function attempt(): HasOne
    {
        return $this->hasOne(PpdbExamAttempt::class, 'assignment_id');
    }
}
