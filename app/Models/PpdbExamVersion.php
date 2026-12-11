<?php

namespace App\Models;

use App\Enums\PpdbExamVersionStatus;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class PpdbExamVersion extends Model
{
    protected $fillable = ['package_id', 'version_number', 'status', 'duration_minutes', 'published_at'];

    protected $attributes = ['status' => 'draft'];

    protected function casts(): array
    {
        return ['status' => PpdbExamVersionStatus::class, 'published_at' => 'datetime'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $version): void {
            if ((int) $version->duration_minutes < 1 || (int) $version->version_number < 1) {
                throw ValidationException::withMessages(['duration_minutes' => 'Durasi dan nomor versi harus lebih dari nol.']);
            }

            if ($version->exists && self::isLockedId($version->getKey())) {
                throw ValidationException::withMessages(['version' => 'Versi tes yang terkunci tidak dapat diubah.']);
            }

            if ($version->status !== PpdbExamVersionStatus::DRAFT) {
                if (! $version->exists || $version->status !== PpdbExamVersionStatus::PUBLISHED) {
                    throw ValidationException::withMessages(['status' => 'Status versi tidak dapat diubah secara langsung.']);
                }
                $version->validateForPublication();
                $version->published_at = $version->published_at ?? now();
            }
        });

        static::deleting(function (self $version): void {
            if (self::isLockedId($version->getKey())) {
                throw ValidationException::withMessages(['version' => 'Versi tes yang terkunci tidak dapat dihapus.']);
            }
        });
    }

    public static function isLockedId(?int $id): bool
    {
        if (! $id) {
            return false;
        }

        return self::query()->whereKey($id)->where(function ($query): void {
            $query->whereIn('status', [PpdbExamVersionStatus::PUBLISHED->value, PpdbExamVersionStatus::ARCHIVED->value])
                ->orWhereHas('assignments');
        })->exists();
    }

    public function isLocked(): bool
    {
        return self::isLockedId($this->getKey());
    }

    /** Validates the draft contents before a future publication operation. */
    public function validateForPublication(): void
    {
        $questions = $this->questions()->with('options')->orderBy('position')->get();
        if ($questions->isEmpty()) {
            throw ValidationException::withMessages(['questions' => 'Versi tes harus memiliki soal.']);
        }

        foreach ($questions as $index => $question) {
            if (trim($question->question_text) === '' || (int) $question->position !== $index + 1) {
                throw ValidationException::withMessages(['questions' => 'Teks soal wajib diisi dan nomor soal harus berurutan mulai dari 1.']);
            }
            $codes = $question->options->pluck('option_code')->sort()->values()->all();
            if ($codes !== ['A', 'B', 'C', 'D'] || $question->options->contains(fn ($option) => trim($option->option_text) === '') || $question->options->where('is_correct', true)->count() !== 1) {
                throw ValidationException::withMessages(['questions' => 'Setiap soal harus memiliki empat pilihan A–D dan satu jawaban benar.']);
            }
        }
    }

    public function package(): BelongsTo
    {
        return $this->belongsTo(PpdbExamPackage::class, 'package_id');
    }

    public function questions(): HasMany
    {
        return $this->hasMany(PpdbExamQuestion::class, 'exam_version_id');
    }

    public function assignments(): HasMany
    {
        return $this->hasMany(PpdbExamAssignment::class, 'exam_version_id');
    }

    public function requirements(): HasMany
    {
        return $this->hasMany(PpdbExamRequirement::class, 'exam_version_id');
    }
}
