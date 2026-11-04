<?php

namespace App\Services;

use App\Enums\PpdbDocumentStatus as DocumentStatus;
use App\Enums\PpdbDocumentType;
use App\Enums\PpdbRegistrationStatus as RegistrationStatus;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use Illuminate\Database\QueryException;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PpdbDocumentReview
{
    public static function version(PpdbDocument $document): string
    {
        return hash('sha256', json_encode([$document->id, $document->status->value, $document->file_path, $document->note, $document->getRawOriginal('updated_at')]));
    }

    public function fileInfo(PpdbRegistration $registration, PpdbDocument $document): array
    {
        abort_unless($document->ppdb_registration_id === $registration->id, 404, 'Dokumen tidak ditemukan.');
        abort_unless(preg_match('~^ppdb_documents/'.preg_quote((string) $registration->id, '~').'/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|pdf)$~', $document->file_path) && Storage::disk('local')->exists($document->file_path), 404, 'Berkas tidak tersedia. Hubungi pengelola untuk pemeriksaan.');
        try {
            $mime = Storage::disk('local')->mimeType($document->file_path);
        } catch (\Throwable $e) {
            abort(404, 'Berkas tidak tersedia.');
        }
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true) && ! ($document->type === PpdbDocumentType::PHOTO && $mime === 'application/pdf'), 415, 'Format berkas tidak dapat dipratinjau.');
        $name = mb_substr(preg_replace('/[\x00-\x1F\x7F\\\\\/]/u', '_', $document->original_name), 0, 200);

        return ['mime' => $mime, 'name' => $name ?: 'dokumen'];
    }

    public function verify(PpdbRegistration $registration, PpdbDocument $document, DocumentStatus $decision, string $version, ?string $note): void
    {
        $this->transaction(function () use ($registration, $document, $decision, $version, $note) {
            $current = PpdbRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $this->waiting($current);
            $file = $current->documents()->whereKey($document->id)->lockForUpdate()->firstOrFail();
            if ($file->status !== DocumentStatus::PENDING || ! hash_equals(self::version($file), $version)) {
                $this->conflict('Berkas telah berubah atau sudah diperiksa. Muat ulang halaman sebelum melanjutkan.');
            }
            $this->fileInfo($current, $file);
            $file->update(['status' => $decision, 'note' => $decision === DocumentStatus::REJECTED ? $note : null]);
        });
    }

    public function revision(PpdbRegistration $registration, ?string $instructions): void
    {
        $this->transaction(function () use ($registration, $instructions) {
            $current = PpdbRegistration::whereKey($registration->id)->lockForUpdate()->firstOrFail();
            $this->waiting($current);
            $documents = $current->documents()->orderBy('id')->lockForUpdate()->get();
            $rejected = $documents->filter(fn ($d) => $d->status === DocumentStatus::REJECTED);
            if ($rejected->isEmpty() || $rejected->contains(fn ($d) => trim($d->note ?? '') === '')) {
                $this->conflict('Permintaan perbaikan membutuhkan berkas ditolak dengan catatan yang lengkap.');
            }
            $reasons = $rejected->map(fn ($d) => $d->type->label().': '.$d->note)->implode("\n");
            $current->update(['status' => RegistrationStatus::REVISION, 'admin_note' => trim(($instructions ?: 'Mohon perbaiki berkas berikut sesuai catatan panitia.')."\n\n".$reasons)]);
        });
    }

    private function waiting($registration): void
    {
        if ($registration->status !== RegistrationStatus::WAITING_VERIFICATION) {
            $this->conflict('Pendaftaran tidak lagi menunggu verifikasi. Muat ulang halaman untuk melihat status terbaru.');
        }
    }

    private function conflict(string $message): never
    {
        throw ValidationException::withMessages(['review' => $message]);
    }

    private function transaction(callable $operation): void
    {
        try {
            DB::transaction($operation, 3);
        } catch (QueryException $e) {
            $this->conflict('Perubahan gagal disimpan karena data berubah atau sedang digunakan. Muat ulang halaman dan coba lagi.');
        }
    }
}
