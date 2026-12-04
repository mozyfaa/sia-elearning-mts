<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Validation\ValidationException;

class PpdbExamAnswer extends Model
{
    protected $fillable = ['attempt_id', 'question_id', 'selected_option_id'];

    protected static function booted(): void
    {
        static::saving(function (self $answer): void {
            $versionId = PpdbExamAttempt::query()
                ->join('ppdb_exam_assignments', 'ppdb_exam_attempts.assignment_id', '=', 'ppdb_exam_assignments.id')
                ->where('ppdb_exam_attempts.id', $answer->attempt_id)
                ->value('ppdb_exam_assignments.exam_version_id');
            $questionExists = PpdbExamQuestion::query()
                ->whereKey($answer->question_id)->where('exam_version_id', $versionId)->exists();
            $optionExists = PpdbExamOption::query()
                ->whereKey($answer->selected_option_id)->where('question_id', $answer->question_id)->exists();
            if (! $versionId || ! $questionExists || ! $optionExists) {
                throw ValidationException::withMessages(['answer' => 'Jawaban tidak sesuai dengan soal dan versi tes penugasan.']);
            }
        });
    }

    public function attempt(): BelongsTo
    {
        return $this->belongsTo(PpdbExamAttempt::class, 'attempt_id');
    }

    public function question(): BelongsTo
    {
        return $this->belongsTo(PpdbExamQuestion::class, 'question_id');
    }

    public function selectedOption(): BelongsTo
    {
        return $this->belongsTo(PpdbExamOption::class, 'selected_option_id');
    }
}
