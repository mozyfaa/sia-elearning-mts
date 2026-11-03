<?php

namespace App\Http\Controllers\Siswa;

use App\Http\Controllers\Controller;
use App\Models\SchoolProfile;
use App\Models\SppPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SppController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->student;

        if (!$student) {
            abort(403, 'Data santri Anda belum aktif.');
        }

        $student->load(['classroom', 'entryAcademicYear']);

        $bills = $student->sppBills()
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $totalBills = $bills->sum('amount');
        $totalPaid = $bills->where('status', 'paid')->sum('amount');
        $totalOverdue = $bills->where('status', 'unpaid')->filter(function ($b) {
            return $b->due_date && Carbon::parse($b->due_date)->lt(Carbon::today());
        })->sum('amount');
        $totalRemaining = $bills->where('status', 'unpaid')->sum('amount');

        $latestPayment = $student->payments()
            ->whereNull('voided_at')
            ->latest('paid_at')
            ->first();

        $recentPayments = $student->payments()
            ->whereNull('voided_at')
            ->with('bills')
            ->orderByDesc('paid_at')
            ->take(5)
            ->get();

        return view('siswa.spp.index', compact(
            'student',
            'bills',
            'totalBills',
            'totalPaid',
            'totalOverdue',
            'totalRemaining',
            'latestPayment',
            'recentPayments'
        ));
    }

    public function history(Request $request): View
    {
        $student = $request->user()->student;

        if (!$student) {
            abort(403, 'Data santri Anda belum aktif.');
        }

        $payments = $student->payments()
            ->whereNull('voided_at')
            ->with(['bills', 'receiver'])
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(10);

        return view('siswa.spp.history', compact('student', 'payments'));
    }

    public function receipt(Request $request, SppPayment $payment)
    {
        $student = $request->user()->student;

        if (!$student || $payment->student_id !== $student->id) {
            abort(403, 'Anda tidak berhak mengakses kwitansi pembayaran ini.');
        }

        if ($payment->isVoided()) {
            abort(403, 'Kwitansi ini telah dibatalkan.');
        }

        $payment->load(['student.classroom', 'student.entryAcademicYear', 'receiver', 'bills']);
        $school = SchoolProfile::first();

        $pdf = Pdf::loadView('pdf.spp-receipt', ['sppPayment' => $payment, 'school' => $school])
            ->setPaper('a5', 'landscape');

        return $pdf->stream("Kwitansi-{$payment->receipt_number}.pdf");
    }
}
