<?php

namespace App\Http\Controllers\Admin;

use App\Enums\PpdbDocumentStatus;
use App\Enums\PpdbRegistrationStatus;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbDocument;
use App\Models\PpdbQuota;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Services\ConvertRegistrationToStudent;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\View\View;

class PpdbVerificationController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');
        $waveId = $request->get('wave_id');
        $trackId = $request->get('track_id');
        $status = $request->get('status');

        $activeYear = AcademicYear::where('is_active', true)->first();

        $waves = PpdbWave::when($activeYear, fn($q) => $q->where('academic_year_id', $activeYear->id))->get();
        $tracks = PpdbTrack::all();

        $registrations = PpdbRegistration::with(['wave', 'track', 'academicYear', 'classroom'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('full_name', 'like', "%{$search}%")
                        ->orWhere('registration_number', 'like', "%{$search}%")
                        ->orWhere('nisn', 'like', "%{$search}%");
                });
            })
            ->when($waveId, fn($q) => $q->where('ppdb_wave_id', $waveId))
            ->when($trackId, fn($q) => $q->where('ppdb_track_id', $trackId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(15)
            ->withQueryString();

        return view('admin.ppdb.index', compact('registrations', 'waves', 'tracks', 'search', 'waveId', 'trackId', 'status'));
    }

    public function show(PpdbRegistration $registration): View
    {
        $registration->load(['user', 'wave', 'track', 'documents', 'academicYear', 'decidedBy', 'classroom', 'student']);

        // Classrooms available in that academic year with capacity count
        $classrooms = Classroom::withCount('students')
            ->where('academic_year_id', $registration->academic_year_id)
            ->where('grade_level', 7) // Entry grade
            ->get();

        // Check quota info
        $quota = PpdbQuota::where('ppdb_wave_id', $registration->ppdb_wave_id)
            ->where('ppdb_track_id', $registration->ppdb_track_id)
            ->first();

        $acceptedCount = PpdbRegistration::where('ppdb_wave_id', $registration->ppdb_wave_id)
            ->where('ppdb_track_id', $registration->ppdb_track_id)
            ->where('status', PpdbRegistrationStatus::ACCEPTED)
            ->count();

        $quotaRemaining = $quota ? max(0, $quota->quota - $acceptedCount) : 0;

        $allApproved = $registration->allMandatoryDocumentsApproved();
        $hasRejected = $registration->hasRejectedDocument();

        return view('admin.ppdb.show', compact(
            'registration',
            'classrooms',
            'quota',
            'acceptedCount',
            'quotaRemaining',
            'allApproved',
            'hasRejected'
        ));
    }

    public function verifyDocument(Request $request, PpdbDocument $document): RedirectResponse
    {
        $validated = $request->validate([
            'status' => 'required|in:approved,rejected',
            'note' => 'nullable|string|max:500',
        ]);

        if ($validated['status'] === 'rejected' && empty($validated['note'])) {
            return back()->with('error', 'Harap sertakan catatan alasan penolakan berkas.');
        }

        $document->update([
            'status' => $validated['status'] === 'approved' ? PpdbDocumentStatus::APPROVED : PpdbDocumentStatus::REJECTED,
            'note' => $validated['status'] === 'approved' ? null : $validated['note'],
        ]);

        return back()->with('success', 'Status berkas berhasil diperbarui.');
    }

    public function requestRevision(Request $request, PpdbRegistration $registration): RedirectResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $registration->update([
            'status' => PpdbRegistrationStatus::REVISION,
            'admin_note' => $request->input('admin_note') ?? 'Mohon perbaiki berkas yang ditolak sesuai catatan panitia.',
        ]);

        return redirect()->route('admin.ppdb.show', $registration)
            ->with('success', 'Status pendaftaran diubah menjadi Perlu Perbaikan.');
    }

    public function reject(Request $request, PpdbRegistration $registration): RedirectResponse
    {
        $request->validate([
            'admin_note' => 'nullable|string|max:1000',
        ]);

        $registration->update([
            'status' => PpdbRegistrationStatus::REJECTED,
            'admin_note' => $request->input('admin_note') ?? 'Tidak memenuhi kualifikasi penerimaan.',
            'decided_by' => $request->user()->id,
            'decided_at' => now(),
        ]);

        return redirect()->route('admin.ppdb.show', $registration)
            ->with('success', 'Pendaftaran telah ditolak.');
    }

    public function accept(Request $request, PpdbRegistration $registration, ConvertRegistrationToStudent $converter): RedirectResponse
    {
        $request->validate([
            'classroom_id' => 'required|exists:classrooms,id',
        ], [
            'classroom_id.required' => 'Pilih kelas penempatan siswa.',
        ]);

        if (!$registration->allMandatoryDocumentsApproved()) {
            return back()->with('error', 'Semua berkas wajib harus disetujui terlebih dahulu sebelum calon siswa dapat diterima.');
        }

        try {
            $student = $converter->convert($registration, (int) $request->classroom_id, $request->user());

            return redirect()->route('admin.ppdb.show', $registration)
                ->with('success', "Calon siswa berhasil diterima! Dibuatkan data Siswa Baru dengan NIS {$student->nis} dan tagihan SPP 12 bulan.");
        } catch (Exception $e) {
            return back()->with('error', $e->getMessage());
        }
    }
}
