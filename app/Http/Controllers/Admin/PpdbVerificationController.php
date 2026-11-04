<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PpdbDocumentStatus;
use App\Enums\PpdbRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Http\Requests\Ppdb\PreviewDocumentRequest;
use App\Http\Requests\Ppdb\RegistrationFilterRequest;
use App\Http\Requests\Ppdb\RequestRevisionRequest;
use App\Http\Requests\Ppdb\VerifyDocumentRequest;
use App\Models\AcademicYear;
use App\Models\PpdbDocument;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Services\PpdbDocumentReview;
use Illuminate\Support\Facades\Storage;

class PpdbVerificationController extends Controller
{
    public function index(RegistrationFilterRequest $request)
    {
        $filters = $request->validated();
        $query = PpdbRegistration::with(['academicYear', 'wave', 'track', 'documents']);
        if ($search = $filters['search'] ?? null) {
            $query->where(fn ($q) => $q->where('full_name', 'like', '%'.$search.'%')->orWhere('registration_number', 'like', '%'.$search.'%'));
        }
        foreach (['year_id' => 'academic_year_id', 'wave_id' => 'ppdb_wave_id', 'track_id' => 'ppdb_track_id', 'status' => 'status'] as $key => $column) {
            if (isset($filters[$key])) {
                $query->where($column, $filters[$key]);
            }
        }
        $registrations = $query->orderByRaw('CASE WHEN status = ? THEN 0 ELSE 1 END', [PpdbRegistrationStatus::WAITING_VERIFICATION->value])->orderByDesc('submitted_at')->orderByDesc('id')->paginate(15)->withQueryString();

        return view('admin.ppdb.index', ['registrations' => $registrations, 'filters' => $filters, 'academicYears' => AcademicYear::orderByDesc('start_date')->get(), 'waves' => PpdbWave::with('academicYear')->orderBy('id')->get(), 'tracks' => PpdbTrack::orderBy('name')->get()]);
    }

    public function show(PpdbRegistration $registration)
    {
        $registration->load(['academicYear', 'wave', 'track', 'documents', 'user']);
        $requiredTypes = $registration->getRequiredDocumentTypes();
        $documents = $registration->documents->keyBy(fn ($d) => $d->type->value);
        $requiredDocuments = collect($requiredTypes)->map(fn ($type) => $documents->get($type->value))->filter();
        $allApproved = $requiredDocuments->count() === count($requiredTypes) && $requiredDocuments->every(fn ($d) => $d->status === PpdbDocumentStatus::APPROVED);
        $hasRejected = $registration->documents->contains(fn ($d) => $d->status === PpdbDocumentStatus::REJECTED);

        return view('admin.ppdb.show', compact('registration', 'requiredTypes', 'documents', 'allApproved', 'hasRejected'));
    }

    public function preview(PreviewDocumentRequest $request, PpdbRegistration $registration, PpdbDocument $document, PpdbDocumentReview $review)
    {
        $info = $review->fileInfo($registration, $document);
        $headers = ['Content-Type' => $info['mime'], 'Cache-Control' => 'private, no-store, max-age=0', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"];

        return Storage::disk('local')->response($document->file_path, $info['name'], $headers, $request->boolean('download') ? 'attachment' : 'inline');
    }

    public function approve(VerifyDocumentRequest $request, PpdbRegistration $registration, PpdbDocument $document, PpdbDocumentReview $review)
    {
        $review->verify($registration, $document, PpdbDocumentStatus::APPROVED, $request->validated('version'), null);

        return to_route('admin.ppdb.show', $registration)->with('success', 'Dokumen berhasil disetujui. Status pendaftaran tetap menunggu verifikasi.');
    }

    public function rejectDocument(VerifyDocumentRequest $request, PpdbRegistration $registration, PpdbDocument $document, PpdbDocumentReview $review)
    {
        $review->verify($registration, $document, PpdbDocumentStatus::REJECTED, $request->validated('version'), $request->validated('note'));

        return to_route('admin.ppdb.show', $registration)->with('success', 'Dokumen ditolak. Catatan akan tersedia bagi pendaftar.');
    }

    public function requestRevision(RequestRevisionRequest $request, PpdbRegistration $registration, PpdbDocumentReview $review)
    {
        $review->revision($registration, $request->validated('admin_note'));

        return to_route('admin.ppdb.show', $registration)->with('success', 'Permintaan perbaikan berhasil dikirim kepada pendaftar.');
    }
}
