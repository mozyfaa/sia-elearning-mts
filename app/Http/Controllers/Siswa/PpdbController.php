<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\PpdbDocumentStatus;
use App\Enums\PpdbDocumentType;
use App\Enums\PpdbRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\PpdbDocument;
use App\Models\SchoolProfile;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class PpdbController extends Controller
{
    public function index(Request $request): View
    {
        $user = $request->user();
        $registration = $user->ppdbRegistration()
            ->with(['wave', 'track', 'documents', 'academicYear', 'classroom'])
            ->first();

        if (!$registration) {
            return view('siswa.ppdb.no-registration');
        }

        $requiredTypes = $registration->getRequiredDocumentTypes();
        $documents = $registration->documents->keyBy(fn($d) => $d->type instanceof PpdbDocumentType ? $d->type->value : (string) $d->type);

        $uploadedCount = 0;
        foreach ($requiredTypes as $req) {
            $val = $req instanceof PpdbDocumentType ? $req->value : $req;
            if (isset($documents[$val])) {
                $uploadedCount++;
            }
        }

        $totalRequired = count($requiredTypes);
        $allUploaded = ($uploadedCount >= $totalRequired);

        return view('siswa.ppdb.index', compact(
            'registration',
            'requiredTypes',
            'documents',
            'uploadedCount',
            'totalRequired',
            'allUploaded'
        ));
    }

    public function editBiodata(Request $request): View|RedirectResponse
    {
        $registration = $request->user()->ppdbRegistration;

        if (!$registration || !in_array($registration->status, [PpdbRegistrationStatus::PENDING_DOCUMENTS, PpdbRegistrationStatus::REVISION])) {
            return redirect()->route('siswa.ppdb.index')
                ->with('error', 'Biodata tidak dapat diubah pada status saat ini.');
        }

        return view('siswa.ppdb.edit-biodata', compact('registration'));
    }

    public function updateBiodata(Request $request): RedirectResponse
    {
        $registration = $request->user()->ppdbRegistration;

        if (!$registration || !in_array($registration->status, [PpdbRegistrationStatus::PENDING_DOCUMENTS, PpdbRegistrationStatus::REVISION])) {
            return redirect()->route('siswa.ppdb.index')
                ->with('error', 'Biodata tidak dapat diubah pada status saat ini.');
        }

        $validated = $request->validate([
            'full_name' => 'required|string|max:255',
            'nik' => 'required|digits:16',
            'family_card_number' => 'required|digits:16',
            'gender' => 'required|in:L,P',
            'birth_place' => 'required|string|max:100',
            'birth_date' => 'required|date|before:today',
            'address' => 'required|string',
            'phone' => 'required|string',
            'previous_school' => 'required|string|max:255',
            'graduation_year' => 'required|digits:4',
            'report_average' => 'nullable|numeric|between:0,100',
            'father_name' => 'required|string|max:255',
            'father_job' => 'required|string|max:100',
            'mother_name' => 'required|string|max:255',
            'mother_job' => 'required|string|max:100',
            'guardian_name' => 'nullable|string|max:255',
            'guardian_phone' => 'required|string',
        ]);

        $registration->update($validated);
        $request->user()->update(['name' => $validated['full_name']]);

        return redirect()->route('siswa.ppdb.index')
            ->with('success', 'Biodata pendaftaran berhasil diperbarui.');
    }

    public function uploadDocument(Request $request): RedirectResponse
    {
        $registration = $request->user()->ppdbRegistration;

        if (!$registration || !in_array($registration->status, [PpdbRegistrationStatus::PENDING_DOCUMENTS, PpdbRegistrationStatus::REVISION])) {
            return redirect()->route('siswa.ppdb.index')
                ->with('error', 'Unggah berkas tidak diizinkan pada status saat ini.');
        }

        $type = $request->input('type');
        $isPhoto = ($type === 'photo');

        $rules = [
            'type' => 'required|string',
            'file' => $isPhoto
                ? 'required|image|mimes:jpg,jpeg,png|max:2048'
                : 'required|file|mimes:jpg,jpeg,png,pdf|max:2048',
        ];

        $validated = $request->validate($rules, [
            'file.required' => 'Pilih berkas yang ingin diunggah.',
            'file.max' => 'Ukuran berkas maksimal 2 MB.',
            'file.mimes' => $isPhoto ? 'Pas foto wajib berformat JPG atau PNG.' : 'Format berkas harus JPG, PNG, atau PDF.',
        ]);

        $existingDoc = PpdbDocument::where('ppdb_registration_id', $registration->id)
            ->where('type', $type)
            ->first();

        if ($existingDoc && Storage::disk('local')->exists($existingDoc->file_path)) {
            Storage::disk('local')->delete($existingDoc->file_path);
        }

        $file = $request->file('file');
        $storedPath = $file->store("ppdb_documents/{$registration->id}", 'local');

        PpdbDocument::updateOrCreate(
            [
                'ppdb_registration_id' => $registration->id,
                'type' => $type,
            ],
            [
                'file_path' => $storedPath,
                'original_name' => $file->getClientOriginalName(),
                'status' => PpdbDocumentStatus::PENDING,
                'note' => null,
            ]
        );

        return redirect()->route('siswa.ppdb.index')
            ->with('success', 'Berkas berhasil diunggah.');
    }

    public function submitVerification(Request $request): RedirectResponse
    {
        $registration = $request->user()->ppdbRegistration;

        if (!$registration) {
            abort(404);
        }

        if (!$registration->allMandatoryDocumentsUploaded()) {
            return back()->with('error', 'Semua berkas wajib harus diunggah sebelum dapat mengajukan verifikasi.');
        }

        $registration->update([
            'status' => PpdbRegistrationStatus::WAITING_VERIFICATION,
            'submitted_at' => now(),
        ]);

        return redirect()->route('siswa.ppdb.index')
            ->with('success', 'Berkas pendaftaran berhasil diajukan untuk verifikasi panitia PPDB.');
    }

    public function viewDocument(Request $request, PpdbDocument $document): StreamedResponse
    {
        $user = $request->user();

        // Must be the owner or an admin/superadmin
        if ($document->registration->user_id !== $user->id && !$user->isAdmin() && !$user->isSuperAdmin()) {
            abort(403, 'Anda tidak berhak melihat dokumen ini.');
        }

        if (!Storage::disk('local')->exists($document->file_path)) {
            abort(404, 'File dokumen fisik tidak ditemukan pada sistem.');
        }

        return Storage::disk('local')->response($document->file_path, $document->original_name);
    }

    public function printProof(Request $request)
    {
        $user = $request->user();
        $registration = $user->ppdbRegistration()
            ->with(['wave', 'track', 'academicYear', 'classroom'])
            ->firstOrFail();

        $school = SchoolProfile::first();

        $pdf = Pdf::loadView('pdf.registration-proof', compact('registration', 'school'))
            ->setPaper('a4', 'portrait');

        return $pdf->stream("Bukti-Pendaftaran-{$registration->registration_number}.pdf");
    }
}
