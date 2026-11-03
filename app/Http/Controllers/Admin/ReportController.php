<?php

namespace App\Http\Controllers\Admin;

use App\Exports\ArrearsExport;
use App\Exports\PpdbRegistrationsExport;
use App\Exports\SppPaymentsExport;
use App\Http\Controllers\Controller;
use App\Models\AcademicYear;
use App\Models\Classroom;
use App\Models\PpdbRegistration;
use App\Models\PpdbTrack;
use App\Models\PpdbWave;
use App\Models\SppPayment;
use App\Models\Student;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

class ReportController extends Controller
{
    public function payments(Request $request): View|BinaryFileResponse
    {
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');
        $method = $request->get('method');

        if ($request->get('export') === 'excel') {
            $filename = 'Rekap-Pembayaran-SPP-' . date('Y-m-d') . '.xlsx';
            return Excel::download(new SppPaymentsExport($startDate, $endDate, $method), $filename);
        }

        $payments = SppPayment::with(['student.classroom', 'receiver', 'bills'])
            ->when($startDate, fn($q) => $q->whereDate('paid_at', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('paid_at', '<=', $endDate))
            ->when($method, fn($q) => $q->where('method', $method))
            ->orderByDesc('paid_at')
            ->paginate(20)
            ->withQueryString();

        $totalAmount = SppPayment::whereNull('voided_at')
            ->when($startDate, fn($q) => $q->whereDate('paid_at', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('paid_at', '<=', $endDate))
            ->when($method, fn($q) => $q->where('method', $method))
            ->sum('total_amount');

        return view('admin.reports.payments', compact('payments', 'startDate', 'endDate', 'method', 'totalAmount'));
    }

    public function arrears(Request $request): View|BinaryFileResponse
    {
        $classroomId = $request->get('classroom_id');
        $academicYearId = $request->get('academic_year_id');

        $activeYear = AcademicYear::where('is_active', true)->first();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $classrooms = Classroom::orderBy('grade_level')->orderBy('name')->get();

        $selectedYearId = $academicYearId ?: ($activeYear ? $activeYear->id : optional($academicYears->first())->id);

        if ($request->get('export') === 'excel') {
            $filename = 'Daftar-Tunggakan-SPP-' . date('Y-m-d') . '.xlsx';
            return Excel::download(new ArrearsExport($classroomId ? (int)$classroomId : null, (int)$selectedYearId), $filename);
        }

        $today = Carbon::today();

        $students = Student::where('status', 'active')
            ->when($classroomId, fn($q) => $q->where('classroom_id', $classroomId))
            ->when($selectedYearId, fn($q) => $q->where('entry_academic_year_id', $selectedYearId))
            ->with(['classroom', 'sppBills' => function ($q) use ($today) {
                $q->where('status', 'unpaid')
                    ->where('due_date', '<', $today)
                    ->orderBy('year')
                    ->orderBy('month');
            }])
            ->get()
            ->filter(fn($st) => $st->sppBills->isNotEmpty());

        $totalOverdueAmount = $students->sum(fn($st) => $st->sppBills->sum('amount'));

        return view('admin.reports.arrears', compact(
            'students',
            'academicYears',
            'classrooms',
            'selectedYearId',
            'classroomId',
            'totalOverdueAmount'
        ));
    }

    public function ppdb(Request $request): View|BinaryFileResponse
    {
        $academicYearId = $request->get('academic_year_id');
        $waveId = $request->get('wave_id');
        $trackId = $request->get('track_id');
        $status = $request->get('status');

        $activeYear = AcademicYear::where('is_active', true)->first();
        $academicYears = AcademicYear::orderByDesc('start_date')->get();
        $selectedYearId = $academicYearId ?: ($activeYear ? $activeYear->id : optional($academicYears->first())->id);

        $waves = PpdbWave::when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))->get();
        $tracks = PpdbTrack::all();

        if ($request->get('export') === 'excel') {
            $filename = 'Rekap-Pendaftar-PPDB-' . date('Y-m-d') . '.xlsx';
            return Excel::download(
                new PpdbRegistrationsExport(
                    $selectedYearId ? (int)$selectedYearId : null,
                    $waveId ? (int)$waveId : null,
                    $trackId ? (int)$trackId : null,
                    $status
                ),
                $filename
            );
        }

        $registrations = PpdbRegistration::with(['wave', 'track', 'classroom', 'academicYear'])
            ->when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($waveId, fn($q) => $q->where('ppdb_wave_id', $waveId))
            ->when($trackId, fn($q) => $q->where('ppdb_track_id', $trackId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->orderByDesc('created_at')
            ->paginate(20)
            ->withQueryString();

        $totalRegistrations = PpdbRegistration::when($selectedYearId, fn($q) => $q->where('academic_year_id', $selectedYearId))
            ->when($waveId, fn($q) => $q->where('ppdb_wave_id', $waveId))
            ->when($trackId, fn($q) => $q->where('ppdb_track_id', $trackId))
            ->when($status, fn($q) => $q->where('status', $status))
            ->count();

        return view('admin.reports.ppdb', compact(
            'registrations',
            'academicYears',
            'waves',
            'tracks',
            'selectedYearId',
            'waveId',
            'trackId',
            'status',
            'totalRegistrations'
        ));
    }
}
