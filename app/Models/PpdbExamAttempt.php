<?php

namespace App\Models;

use App\Enums\PpdbExamAttemptStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class PpdbExamAttempt extends Model
{
    protected $fillable = ['assignment_id', 'started_at', 'expires_at', 'submitted_at', 'status', 'score'];

    protected $attributes = ['status' => 'in_progress'];

    protected static function booted(): void
    {
        static::updating(function (self $attempt): void {
            $assignmentId = self::query()->whereKey($attempt->getKey())->value('assignment_id');
            if ((int) $assignmentId !== (int) $attempt->assignment_id) {
                throw ValidationException::withMessages(['attempt' => 'Penugasan attempt tidak dapat diubah.']);
            }
        });
        static::deleting(function (): void {
            throw ValidationException::withMessages(['attempt' => 'Attempt yang tersimpan tidak dapat dihapus.']);
        });
    }

    protected function casts(): array
    {
        return [
            'status' => PpdbExamAttemptStatus::class,
            'started_at' => 'datetime',
            'expires_at' => 'datetime',
            'submitted_at' => 'datetime',
            'score' => 'decimal:2',
        ];
    }

    public function assignment(): BelongsTo
    {
        return $this->belongsTo(PpdbExamAssignment::class, 'assignment_id');
    }

    public function answers(): HasMany
    {
        return $this->hasMany(PpdbExamAnswer::class, 'attempt_id');
    }
}
