<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class PpdbExamOption extends Model
{
    protected $fillable = ['question_id', 'option_code', 'option_text', 'is_correct'];

    protected $hidden = ['is_correct'];

    protected function casts(): array
    {
        return ['is_correct' => 'boolean'];
    }

    protected static function booted(): void
    {
        static::saving(function (self $option): void {
            $original = $option->exists ? self::query()->whereKey($option->getKey())->value('question_id') : null;
            if (self::questionIsLocked($original) || self::questionIsLocked($option->question_id)) {
                throw ValidationException::withMessages(['option' => 'Pilihan pada versi terkunci tidak dapat diubah.']);
            }
            if (! in_array($option->option_code, ['A', 'B', 'C', 'D'], true)) {
                throw ValidationException::withMessages(['option_code' => 'Kode pilihan harus A, B, C, atau D.']);
            }
        });
        static::deleting(function (self $option): void {
            $original = self::query()->whereKey($option->getKey())->value('question_id');
            if (self::questionIsLocked($original)) {
                throw ValidationException::withMessages(['option' => 'Pilihan pada versi terkunci tidak dapat dihapus.']);
            }
        });
    }

    private static function questionIsLocked(?int $questionId): bool
    {
        $versionId = $questionId ? PpdbExamQuestion::query()->whereKey($questionId)->value('exam_version_id') : null;

        return PpdbExamVersion::isLockedId($versionId);
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(PpdbExamQuestion::class, 'question_id');
    }
}
