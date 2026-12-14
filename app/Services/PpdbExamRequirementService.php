<?php

namespace App\Services;

use App\Enums\PpdbExamVersionStatus;
use App\Models\AcademicYear;
use App\Models\PpdbExamRequirement;
use App\Models\PpdbExamVersion;
use App\Models\PpdbRegistration;
use App\Models\PpdbWave;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PpdbExamRequirementService
{
    private function authorize(User $actor): void
    {
        abort_unless($actor->isActive() && $actor->isSuperAdmin(), 403);
    }

    public function create(User $actor, array $data): PpdbExamRequirement
    {
        $this->authorize($actor);

        return DB::transaction(function () use ($data) {
            AcademicYear::whereKey($data['academic_year_id'])->lockForUpdate()->firstOrFail();
            $version = PpdbExamVersion::whereKey($data['exam_version_id'])->lockForUpdate()->firstOrFail();
            if ($version->status !== PpdbExamVersionStatus::PUBLISHED) {
                throw ValidationException::withMessages(['exam_version_id' => 'Pilih versi tes yang telah diterbitkan.']);
            }
            if (! empty($data['ppdb_wave_id']) && ! PpdbWave::whereKey($data['ppdb_wave_id'])->where('academic_year_id', $data['academic_year_id'])->exists()) {
                throw ValidationException::withMessages(['ppdb_wave_id' => 'Gelombang tidak sesuai tahun ajaran.']);
            }

            return PpdbExamRequirement::create(['academic_year_id' => $data['academic_year_id'], 'exam_version_id' => $version->id, 'ppdb_wave_id' => $data['ppdb_wave_id'] ?? null, 'ppdb_track_id' => $data['ppdb_track_id'] ?? null, 'effective_from' => $data['effective_from'], 'is_enabled' => false]);
        }, 3);
    }

    public function setEnabled(User $actor, PpdbExamRequirement $requirement, bool $enabled): void
    {
        $this->authorize($actor);
        DB::transaction(function () use ($requirement, $enabled) {
            AcademicYear::whereKey($requirement->academic_year_id)->lockForUpdate()->firstOrFail();
            $requirement = PpdbExamRequirement::whereKey($requirement->id)->lockForUpdate()->firstOrFail();
            if ($requirement->is_enabled === $enabled) {
                return;
            }
            if ($requirement->effective_from->lessThanOrEqualTo(today())) {
                throw ValidationException::withMessages(['requirement' => 'Aturan hanya dapat diubah sebelum tanggal efektif.']);
            }
            if ($enabled) {
                $version = PpdbExamVersion::whereKey($requirement->exam_version_id)->lockForUpdate()->firstOrFail();
                if ($version->status !== PpdbExamVersionStatus::PUBLISHED) {
                    throw ValidationException::withMessages(['requirement' => 'Versi tes harus diterbitkan.']);
                }
                $conflict = PpdbExamRequirement::where('academic_year_id', $requirement->academic_year_id)->where('is_enabled', true)->whereKeyNot($requirement->id)
                    ->where(fn ($q) => $q->whereNull('ppdb_wave_id')->when($requirement->ppdb_wave_id, fn ($q) => $q->orWhere('ppdb_wave_id', $requirement->ppdb_wave_id), fn ($q) => $q->orWhereNotNull('ppdb_wave_id')))
                    ->where(fn ($q) => $q->whereNull('ppdb_track_id')->when($requirement->ppdb_track_id, fn ($q) => $q->orWhere('ppdb_track_id', $requirement->ppdb_track_id), fn ($q) => $q->orWhereNotNull('ppdb_track_id')))->exists();
                if ($conflict) {
                    throw ValidationException::withMessages(['requirement' => 'Cakupan bertabrakan dengan aturan aktif lain.']);
                }
            }
            $requirement->update(['is_enabled' => $enabled]);
        }, 3);
    }

    public function assertSatisfied(PpdbRegistration $registration): void
    {
        if (! $registration->created_at) {
            return;
        }
        $requirements = PpdbExamRequirement::where('academic_year_id', $registration->academic_year_id)->where('is_enabled', true)
            ->whereDate('effective_from', '<=', today())->whereDate('effective_from', '<=', $registration->created_at->toDateString())
            ->where(fn ($q) => $q->whereNull('ppdb_wave_id')->orWhere('ppdb_wave_id', $registration->ppdb_wave_id))
            ->where(fn ($q) => $q->whereNull('ppdb_track_id')->orWhere('ppdb_track_id', $registration->ppdb_track_id))->lockForUpdate()->get();
        foreach ($requirements as $requirement) {
            $assignment = $registration->examAssignments()->where('exam_version_id', $requirement->exam_version_id)->lockForUpdate()->first();
            $attempt = $assignment?->attempt()->lockForUpdate()->first();
            if (! $attempt || ! in_array($attempt->status->value, ['submitted', 'expired'], true) || $attempt->score === null) {
                throw ValidationException::withMessages(['decision' => 'Calon siswa belum menyelesaikan tes seleksi wajib. Selesaikan tes terlebih dahulu sebelum melakukan penerimaan.']);
            }
        }
    }
}
