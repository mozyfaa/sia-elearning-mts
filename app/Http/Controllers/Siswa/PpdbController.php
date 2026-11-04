<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\PpdbDocumentStatus;
use App\Enums\UserRole;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\BiodataRequest;
use App\Http\Requests\Ppdb\DocumentRequest;
use App\Http\Requests\Ppdb\SubmissionRequest;
use App\Models\PpdbDocument;
use App\Services\GeneratePpdbProofPdf;
use App\Services\PpdbApplicant;
use Illuminate\Database\QueryException;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Validation\ValidationException;

class PpdbController extends Controller
{
    public function index(Request $request, PpdbApplicant $applicant)
    {
        $registration = $request->user()->ppdbRegistration()->with(['wave', 'track', 'documents', 'academicYear', 'classroom', 'student.classroom'])->first();
        if (! $registration) {
            return view('siswa.ppdb.no-registration');
        }
        $requiredTypes = $registration->getRequiredDocumentTypes();
        $documents = $registration->documents->keyBy(fn ($d) => $d->type->value);
        $uploadedCount = 0;
        foreach ($requiredTypes as $type) {
            $doc = $documents->get($type->value);
            if ($doc && $doc->status !== PpdbDocumentStatus::REJECTED && Storage::disk('local')->exists($doc->file_path)) {
                $uploadedCount++;
            }
        }
        $totalRequired = count($requiredTypes);
        $allUploaded = $applicant->ready($registration);

        return view('siswa.ppdb.index', compact('registration', 'requiredTypes', 'documents', 'uploadedCount', 'totalRequired', 'allUploaded'));
    }

    public function editBiodata(Request $request, PpdbApplicant $applicant)
    {
        $registration = $applicant->owned($request->user());
        $applicant->editable($registration);

        return view('siswa.ppdb.edit-biodata', compact('registration'));
    }

    public function updateBiodata(BiodataRequest $request, PpdbApplicant $applicant)
    {
        try {
            DB::transaction(function () use ($request, $applicant) {
                $registration = $applicant->owned($request->user(), true);
                $applicant->editable($registration);
                $registration->update($request->validated());
                $request->user()->update(['name' => $request->validated('full_name')]);
            });
        } catch (QueryException $e) {
            throw ValidationException::withMessages(['nisn' => 'NISN sudah digunakan atau data berubah. Silakan periksa kembali.']);
        }

        return to_route('siswa.ppdb.index')->with('success', 'Biodata berhasil diperbarui.');
    }

    public function uploadDocument(DocumentRequest $request, PpdbApplicant $applicant)
    {
        $applicant->upload($request->user(), $request->file('file'), $request->validated('type'));

        return to_route('siswa.ppdb.index')->with('success', 'Berkas berhasil diunggah.');
    }

    public function submitVerification(SubmissionRequest $request, PpdbApplicant $applicant)
    {
        $applicant->submit($request->user());

        return to_route('siswa.ppdb.index')->with('success', 'Pendaftaran berhasil dikirim untuk verifikasi.');
    }

    public function proof(Request $request, GeneratePpdbProofPdf $pdf)
    {
        $registration = $request->user()->ppdbRegistration()->firstOrFail();

        return $pdf->download($registration);
    }

    public function viewDocument(Request $request, PpdbDocument $document)
    {
        abort_unless($request->user()->isActive() && $request->user()->role === UserRole::SISWA && $document->registration->user_id === $request->user()->id, 403, 'Anda tidak berhak mengakses dokumen ini.');
        abort_unless(preg_match('~^ppdb_documents/[0-9]+/[a-zA-Z0-9_-]+\.(jpg|jpeg|png|pdf)$~', $document->file_path) && Storage::disk('local')->exists($document->file_path), 404, 'Dokumen tidak tersedia.');

        return Storage::disk('local')->download($document->file_path, $document->original_name, ['Cache-Control' => 'private, no-store, max-age=0', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => 'sandbox']);
    }
}
