<?php

namespace App\Services;

use App\Enums\PpdbExamVersionStatus;
use App\Models\PpdbExamAssignment;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamVersion;
use App\Models\PpdbRegistration;
use App\Models\User;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Gate;
use Illuminate\Validation\ValidationException;

class PpdbExamAssignmentService
{
    public function assign(User $user, PpdbRegistration $registration, PpdbExamPackage $package, PpdbExamVersion $version): PpdbExamAssignment
    {
        Gate::forUser($user)->authorize('create', PpdbExamAssignment::class);

        return DB::transaction(function () use ($user, $registration, $package, $version) {
            $registration = PpdbRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $version = PpdbExamVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
            if ($version->package_id !== $package->id || $version->status !== PpdbExamVersionStatus::PUBLISHED) {
                throw ValidationException::withMessages(['version' => 'Pilih versi terbit yang sesuai dengan paket.']);
            }
            $registration->load(['track', 'documents']);
            $candidate = new PpdbExamAssignment(['assigned_at' => now()]);
            $candidate->setRelation('registration', $registration);
            $candidate->setRelation('version', $version);
            if (! app(PpdbExamAttemptService::class)->eligible($candidate)) {
                throw ValidationException::withMessages(['registration' => 'Pendaftar belum memenuhi syarat penugasan tes.']);
            }
            $version->validateForPublication();
            $existing = $registration->examAssignments()->where('exam_version_id', $version->id)->first();
            if ($existing) {
                return $existing;
            }
            if ($registration->examAssignments()->whereHas('version', fn ($query) => $query->where('package_id', $package->id))->exists()) {
                throw ValidationException::withMessages(['version' => 'Paket ini sudah ditugaskan dalam versi lain.']);
            }

            return $registration->examAssignments()->create(['exam_version_id' => $version->id, 'assigned_at' => now(), 'assigned_by' => $user->id]);
        }, 3);
    }
}
