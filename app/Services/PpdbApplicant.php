<?php

namespace App\Services;

use App\Enums\PpdbDocumentStatus as DocumentStatus;
use App\Enums\PpdbRegistrationStatus as Status;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use Illuminate\Database\Eloquent\ModelNotFoundException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PpdbApplicant
{
    public function owned($user, bool $lock = false): PpdbRegistration
    {
        return $user->ppdbRegistration()->when($lock, fn ($q) => $q->lockForUpdate())->firstOrFail();
    }

    public function editable($registration): void
    {
        if (! in_array($registration->status, [Status::PENDING_DOCUMENTS, Status::REVISION], true)) {
            $this->fail('Pendaftaran terkunci pada status saat ini.');
        }
    }

    public function fail(string $message): never
    {
        throw ValidationException::withMessages(['registration' => $message]);
    }

    public function ready($registration): bool
    {
        foreach ($registration->getRequiredDocumentTypes() as $type) {
            $doc = $registration->documents->first(fn ($d) => $d->type === $type);
            if (! $doc || $doc->status === DocumentStatus::REJECTED || ! Storage::disk('local')->exists($doc->file_path)) {
                return false;
            }
        }

        return ! $registration->documents->contains(fn ($doc) => $doc->status === DocumentStatus::REJECTED);
    }

    public function upload($user, $file, $type): void
    {
        $new = null;
        try {
            DB::transaction(function () use ($user, $file, $type, &$new) {
                $registration = $this->owned($user, true);
                $this->editable($registration);
                $document = $registration->documents()->where('type', $type)->lockForUpdate()->first();
                if ($registration->status === Status::REVISION && $document && $document->status !== DocumentStatus::REJECTED) {
                    $this->fail('Pada status revisi, hanya berkas ditolak yang boleh diganti.');
                }
                $new = $file->store('ppdb_documents/'.$registration->id, 'local');
                if (! $new) {
                    $this->fail('Berkas gagal disimpan. Silakan coba lagi.');
                }
                $old = $document?->file_path;
                $name = mb_substr(preg_replace('/[\x00-\x1F\x7F\\\\\/]/u', '_', $file->getClientOriginalName()), 0, 255);
                $registration->documents()->updateOrCreate(['type' => $type], ['file_path' => $new, 'original_name' => $name, 'status' => DocumentStatus::PENDING, 'note' => null]);
                if ($old) {
                    DB::afterCommit(function () use ($old) {
                        if (preg_match('~^ppdb_documents/[0-9]+/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|pdf)$~', $old) && ! PpdbDocument::where('file_path', $old)->exists()) {
                            try {
                                Storage::disk('local')->delete($old);
                            } catch (\Throwable $cleanupError) {
                                report($cleanupError);
                            }
                        }
                    });
                }
            });
        } catch (\Throwable $e) {
            if ($new) {
                Storage::disk('local')->delete($new);
            }if ($e instanceof ValidationException || $e instanceof ModelNotFoundException) {
                throw $e;
            } $this->fail('Berkas gagal disimpan. Silakan coba lagi.');
        }
    }

    public function submit($user): void
    {
        DB::transaction(function () use ($user) {
            $registration = $this->owned($user, true);
            $this->editable($registration);
            $track = PpdbTrack::whereKey($registration->ppdb_track_id)->lockForUpdate()->firstOrFail();
            $registration->setRelation('track', $track);
            $registration->setRelation('documents', $registration->documents()->lockForUpdate()->get());
            if (! $this->ready($registration)) {
                $this->fail('Lengkapi seluruh dokumen wajib dan perbaiki berkas ditolak sebelum mengirim.');
            }$registration->update(['status' => Status::WAITING_VERIFICATION, 'submitted_at' => now()]);
        });
    }
}
