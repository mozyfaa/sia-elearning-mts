<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\PpdbDocumentStatus;
use App\Http\Controllers\Controller;
use App\Services\ReportData;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;

class DashboardController extends Controller
{
    public function index(Request $request, ReportData $reports): View
    {
        $user = $request->user();
        $student = $user->student()->with(['classroom.academicYear', 'entryAcademicYear'])->first();
        $registration = $user->ppdbRegistration()->with(['wave', 'track', 'documents', 'academicYear'])->first();
        $requiredTypes = $registration?->getRequiredDocumentTypes() ?? [];
        $documentProgress = collect($requiredTypes)->map(function ($type) use ($registration) {
            $document = $registration->documents->first(fn ($doc) => $doc->type === $type);
            $available = $document && Storage::disk('local')->exists($document->file_path);

            return ['type' => $type, 'document' => $document, 'ready' => $available && $document->status !== PpdbDocumentStatus::REJECTED, 'approved' => $available && $document->status === PpdbDocumentStatus::APPROVED];
        });

        $isActiveStudent = $student && $student->isActive();

        $billThisMonth = null;
        $totalArrears = 0;
        $lastPayment = null;

        if ($isActiveStudent) {
            $today = Carbon::today();
            $billThisMonth = $student->sppBills()
                ->where('month', $today->month)
                ->where('year', $today->year)
                ->first();

            $totalArrears = (int) $reports->overdueBills(['student_id' => $student->id])->sum('amount');

            $lastPayment = $student->payments()
                ->whereNull('voided_at')
                ->latest('paid_at')->orderByDesc('id')
                ->first();
        }

        return view('siswa.dashboard', compact(
            'user',
            'student',
            'registration',
            'isActiveStudent',
            'billThisMonth',
            'totalArrears',
            'lastPayment', 'documentProgress'
        ));
    }

    public function profile(Request $request): View
    {
        $user = $request->user();
        $student = $user->student;

        if (! $student) {
            abort(403, 'Data santri Anda belum aktif.');
        }

        $student->load(['classroom.homeroomTeacher', 'entryAcademicYear', 'registration.wave', 'registration.track']);

        return view('siswa.profile', compact('user', 'student'));
    }
}
