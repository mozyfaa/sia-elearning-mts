<?php

namespace App\Services;

use App\Enums\PpdbExamAttemptStatus as AttemptStatus;
use App\Enums\PpdbExamVersionStatus;
use App\Enums\PpdbRegistrationStatus;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamAttempt;
use App\Models\PpdbExamOption;
use App\Models\PpdbExamQuestion;
use App\Models\PpdbRegistration;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PpdbExamAttemptService
{
    public function eligible(PpdbExamAssignment $assignment): bool
    {
        $registration = $assignment->registration;

        return $assignment->assigned_at <= now()
            && $assignment->version->status === PpdbExamVersionStatus::PUBLISHED
            && $registration->status === PpdbRegistrationStatus::WAITING_VERIFICATION
            && $registration->submitted_at !== null
            && $registration->allMandatoryDocumentsApproved();
    }

    public function start(PpdbExamAssignment $assignment): PpdbExamAttempt
    {
        return DB::transaction(function () use ($assignment) {
            $registration = PpdbRegistration::whereKey($assignment->ppdb_registration_id)->lockForUpdate()->firstOrFail();
            $assignment = PpdbExamAssignment::whereKey($assignment->id)->lockForUpdate()->firstOrFail();
            $attempt = $assignment->attempt()->lockForUpdate()->first();
            if ($attempt) {
                return $this->expireLocked($attempt);
            }
            $registration->load(['track', 'documents']);
            $assignment->setRelation('registration', $registration);
            $assignment->load('version');
            if (! $this->eligible($assignment)) {
                throw ValidationException::withMessages(['exam' => 'Tes belum dapat dimulai. Hubungi pihak madrasah.']);
            }
            $now = now();

            return $assignment->attempt()->create(['started_at' => $now, 'expires_at' => $now->copy()->addMinutes($assignment->version->duration_minutes)]);
        }, 3);
    }

    public function current(PpdbExamAssignment $assignment): ?PpdbExamAttempt
    {
        return DB::transaction(function () use ($assignment) {
            $attempt = $assignment->attempt()->lockForUpdate()->first();

            return $attempt ? $this->expireLocked($attempt) : null;
        }, 3);
    }

    public function expire(int $id): void
    {
        DB::transaction(function () use ($id) {
            $attempt = PpdbExamAttempt::whereKey($id)->lockForUpdate()->first();
            if ($attempt) {
                $this->expireLocked($attempt);
            }
        }, 3);
    }

    private function expireLocked(PpdbExamAttempt $attempt): PpdbExamAttempt
    {
        if ($attempt->status === AttemptStatus::IN_PROGRESS && now()->greaterThanOrEqualTo($attempt->expires_at)) {
            $this->finalize($attempt, AttemptStatus::EXPIRED);
        }

        return $attempt;
    }

    private function finalize(PpdbExamAttempt $attempt, AttemptStatus $status): void
    {
        $versionId = $attempt->assignment()->value('exam_version_id');
        $total = PpdbExamQuestion::where('exam_version_id', $versionId)->count();
        if ($total < 1) {
            throw ValidationException::withMessages(['exam' => 'Soal tes tidak tersedia. Hubungi pihak madrasah.']);
        }
        $correct = $attempt->answers()->whereHas('selectedOption', fn ($q) => $q->where('is_correct', true))->count();
        $attempt->update(['status' => $status, 'submitted_at' => now(), 'score' => round($correct * 100 / $total, 2)]);
    }

    public function submit(PpdbExamAssignment $assignment): ?PpdbExamAttempt
    {
        return DB::transaction(function () use ($assignment) {
            $attempt = $assignment->attempt()->lockForUpdate()->first();
            if (! $attempt) {
                return null;
            }
            $this->expireLocked($attempt);
            if ($attempt->status === AttemptStatus::IN_PROGRESS) {
                $this->finalize($attempt, AttemptStatus::SUBMITTED);
            }

            return $attempt;
        }, 3);
    }

    public function save(PpdbExamAssignment $assignment, int $questionId, int $optionId, int $expectedRevision): array
    {
        return DB::transaction(function () use ($assignment, $questionId, $optionId, $expectedRevision) {
            $attempt = $assignment->attempt()->lockForUpdate()->first();
            if (! $attempt) {
                return ['result' => 'not_started'];
            }
            $this->expireLocked($attempt);
            if ($attempt->status !== AttemptStatus::IN_PROGRESS) {
                return ['result' => 'finished'];
            }
            $valid = PpdbExamQuestion::whereKey($questionId)->where('exam_version_id', $assignment->exam_version_id)->exists()
                && PpdbExamOption::whereKey($optionId)->where('question_id', $questionId)->exists();
            if (! $valid) {
                return ['result' => 'invalid'];
            }
            $answer = $attempt->answers()->where('question_id', $questionId)->first();
            if ((int) ($answer?->revision ?? 0) !== $expectedRevision) {
                return ['result' => 'conflict'];
            }
            if ($answer) {
                $answer->selected_option_id = $optionId;
                $answer->revision = $expectedRevision + 1;
                $answer->save();
            } else {
                $answer = $attempt->answers()->make(['question_id' => $questionId, 'selected_option_id' => $optionId]);
                $answer->revision = 1;
                $answer->save();
            }

            return ['result' => 'saved', 'revision' => (int) $answer->revision];
        }, 3);
    }
}
