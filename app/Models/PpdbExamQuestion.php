<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\ValidationException;

class PpdbExamQuestion extends Model
{
    protected $fillable = ['exam_version_id', 'question_text', 'position'];

    protected static function booted(): void
    {
        static::saving(function (self $question): void {
            $original = $question->exists ? self::query()->whereKey($question->getKey())->value('exam_version_id') : null;
            if (PpdbExamVersion::isLockedId($original) || PpdbExamVersion::isLockedId($question->exam_version_id)) {
                throw ValidationException::withMessages(['question' => 'Soal pada versi terkunci tidak dapat diubah.']);
            }
        });
        static::deleting(function (self $question): void {
            $original = self::query()->whereKey($question->getKey())->value('exam_version_id');
            if (PpdbExamVersion::isLockedId($original)) {
                throw ValidationException::withMessages(['question' => 'Soal pada versi terkunci tidak dapat dihapus.']);
            }
        });
    }

    public function version(): BelongsTo
    {
        return $this->belongsTo(PpdbExamVersion::class, 'exam_version_id');
    }

    public function options(): HasMany
    {
        return $this->hasMany(PpdbExamOption::class, 'question_id');
    }
}
