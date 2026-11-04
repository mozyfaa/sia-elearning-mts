<?php

namespace App\Http\Controllers\Siswa;

use App\Enums\SppBillStatus;
use App\Http\Controllers\Controller;
use App\Models\SppPayment;
use App\Services\GenerateSppReceiptPdf;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\View\View;

class SppController extends Controller
{
    public function index(Request $request): View
    {
        $student = $request->user()->student;

        if (! $student) {
            abort(403, 'Data santri Anda belum aktif.');
        }

        $student->load(['classroom', 'entryAcademicYear']);

        $bills = $student->sppBills()->with('payment')
            ->orderBy('year')
            ->orderBy('month')
            ->get();

        $totalBills = $bills->sum('amount');
        $totalPaid = $bills->where('status', SppBillStatus::PAID)->sum('amount');
        $totalOverdue = $bills->where('status', SppBillStatus::UNPAID)->filter(function ($b) {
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

        if (! $student) {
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

    public function receipt(Request $request, SppPayment $payment, GenerateSppReceiptPdf $pdf)
    {
        abort_unless($payment->student->user_id === $request->user()->id, 403, 'Anda tidak berhak mengakses kwitansi ini.');

        return $pdf->download($payment);
    }
}
