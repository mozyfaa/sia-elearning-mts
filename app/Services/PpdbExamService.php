<?php

namespace App\Services;

use App\Enums\PpdbExamVersionStatus;
use App\Models\PpdbExamPackage;
use App\Models\PpdbExamQuestion;
use App\Models\PpdbExamVersion;
use Illuminate\Support\Facades\DB;
use Illuminate\Validation\ValidationException;

class PpdbExamService
{
    public function packageFingerprint(PpdbExamPackage $package): string
    {
        return hash('sha256', json_encode([$package->id, $package->name, $package->description], JSON_THROW_ON_ERROR));
    }

    public function durationFingerprint(PpdbExamVersion $version): string
    {
        return hash('sha256', json_encode([$version->id, $version->package_id, $version->duration_minutes, $version->status->value], JSON_THROW_ON_ERROR));
    }

    public function updatePackage(PpdbExamPackage $package, array $data): void
    {
        DB::transaction(function () use ($package, $data) {
            $package = PpdbExamPackage::whereKey($package->id)->lockForUpdate()->firstOrFail();
            if (! hash_equals($this->packageFingerprint($package), $data['expected_package_fingerprint'] ?? '')) {
                throw ValidationException::withMessages(['package' => 'Paket telah berubah. Muat ulang halaman sebelum menyimpan kembali.']);
            }
            $package->update(['name' => $data['name'], 'description' => $data['description'] ?? null]);
        }, 3);
    }

    public function questionFingerprint(PpdbExamQuestion $question, bool $lock = false): string
    {
        $query = $question->options()->orderBy('option_code')->orderBy('id');
        if ($lock) {
            $query->lockForUpdate();
        }
        $options = $query->get()->map(fn ($option) => [
            $option->id, $option->option_code, $option->option_text, $option->is_correct,
        ])->all();

        return hash('sha256', json_encode([$question->id, $question->exam_version_id, $question->position, $question->question_text, $options], JSON_THROW_ON_ERROR));
    }

    public function createPackage(array $data, int $userId): PpdbExamPackage
    {
        $hash = hash('sha256', json_encode([$data['name'], $data['description'] ?? null], JSON_THROW_ON_ERROR));

        return DB::transaction(function () use ($data, $userId, $hash) {
            DB::table('ppdb_exam_package_requests')->insertOrIgnore([
                'id' => $data['request_id'], 'user_id' => $userId, 'payload_hash' => $hash,
                'created_at' => now(), 'updated_at' => now(),
            ]);
            $request = DB::table('ppdb_exam_package_requests')->where('id', $data['request_id'])->lockForUpdate()->first();
            if (! $request || (int) $request->user_id !== $userId || ! hash_equals($request->payload_hash, $hash)) {
                throw ValidationException::withMessages(['request_id' => 'Permintaan sudah digunakan atau tidak sesuai. Muat ulang formulir.']);
            }
            if ($request->package_id) {
                return PpdbExamPackage::findOrFail($request->package_id);
            }
            $package = PpdbExamPackage::create(['name' => $data['name'], 'description' => $data['description'] ?? null, 'created_by' => $userId]);
            DB::table('ppdb_exam_package_requests')->where('id', $data['request_id'])->update(['package_id' => $package->id, 'updated_at' => now()]);

            return $package;
        }, 3);
    }

    private function lockedVersion(PpdbExamVersion $version): PpdbExamVersion
    {
        $version = PpdbExamVersion::whereKey($version->id)->lockForUpdate()->firstOrFail();
        if ($version->status !== PpdbExamVersionStatus::DRAFT || $version->isLocked()) {
            throw ValidationException::withMessages(['version' => 'Versi tes terkunci dan tidak dapat diubah.']);
        }

        return $version;
    }

    public function createVersion(PpdbExamPackage $package, array $data): PpdbExamVersion
    {
        return DB::transaction(function () use ($package, $data) {
            $package = PpdbExamPackage::whereKey($package->id)->lockForUpdate()->firstOrFail();
            $next = (int) $package->versions()->max('version_number') + 1;
            if ($next !== (int) $data['expected_version']) {
                throw ValidationException::withMessages(['version' => 'Daftar versi telah berubah. Muat ulang halaman.']);
            }

            return $package->versions()->create(['version_number' => $next, 'duration_minutes' => $data['duration_minutes']]);
        }, 3);
    }

    public function duration(PpdbExamVersion $version, int $duration, string $fingerprint): void
    {
        DB::transaction(function () use ($version, $duration, $fingerprint) {
            $version = $this->lockedVersion($version);
            if (! hash_equals($this->durationFingerprint($version), $fingerprint)) {
                throw ValidationException::withMessages(['duration' => 'Durasi telah berubah. Muat ulang halaman sebelum menyimpan kembali.']);
            }
            $version->update(['duration_minutes' => $duration]);
        }, 3);
    }

    public function saveQuestion(PpdbExamVersion $version, ?PpdbExamQuestion $question, array $data): void
    {
        DB::transaction(function () use ($version, $question, $data) {
            $version = $this->lockedVersion($version);
            if ($question) {
                $question = $version->questions()->whereKey($question->id)->lockForUpdate()->firstOrFail();
                if (! hash_equals($this->questionFingerprint($question, true), $data['expected_fingerprint'] ?? '')) {
                    throw ValidationException::withMessages(['question' => 'Soal telah berubah. Muat ulang halaman sebelum menyimpan kembali.']);
                }
            } else {
                $position = (int) $version->questions()->max('position') + 1;
                if ($position !== (int) $data['expected_position']) {
                    throw ValidationException::withMessages(['question' => 'Daftar soal telah berubah. Muat ulang halaman.']);
                }
                $question = $version->questions()->create(['question_text' => $data['question_text'], 'position' => $position]);
            }
            $question->update(['question_text' => $data['question_text']]);
            foreach (['A', 'B', 'C', 'D'] as $code) {
                $question->options()->updateOrCreate(['option_code' => $code], ['option_text' => $data['options'][$code], 'is_correct' => $data['correct_option'] === $code]);
            }
        }, 3);
    }

    public function deleteQuestion(PpdbExamVersion $version, PpdbExamQuestion $question): void
    {
        DB::transaction(function () use ($version, $question) {
            $version = $this->lockedVersion($version);
            $question = $version->questions()->whereKey($question->id)->lockForUpdate()->firstOrFail();
            $position = $question->position;
            foreach ($question->options()->get() as $option) {
                $option->delete();
            }
            $question->delete();
            foreach ($version->questions()->where('position', '>', $position)->orderBy('position')->get() as $following) {
                $following->update(['position' => $following->position - 1]);
            }
        }, 3);
    }

    public function publish(PpdbExamVersion $version): void
    {
        DB::transaction(function () use ($version) {
            $version = $this->lockedVersion($version);
            $version->validateForPublication();
            $version->update(['status' => PpdbExamVersionStatus::PUBLISHED]);
        }, 3);
    }
}
