<?php

namespace App\Http\Controllers\Admin;

use App\Enums\SppPaymentMethod;
use App\Http\Controllers\Controller;
use App\Models\SchoolProfile;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\Student;
use App\Services\ReceiptNumberGenerator;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Exception;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SppPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $search = $request->get('search');
        $method = $request->get('method');
        $status = $request->get('status');
        $startDate = $request->get('start_date');
        $endDate = $request->get('end_date');

        $payments = SppPayment::with(['student.classroom', 'receiver', 'bills'])
            ->when($search, function ($q) use ($search) {
                $q->where(function ($sub) use ($search) {
                    $sub->where('receipt_number', 'like', "%{$search}%")
                        ->orWhereHas('student', function ($sq) use ($search) {
                            $sq->where('full_name', 'like', "%{$search}%")
                                ->orWhere('nis', 'like', "%{$search}%");
                        });
                });
            })
            ->when($method, fn($q) => $q->where('method', $method))
            ->when($status === 'valid', fn($q) => $q->whereNull('voided_at'))
            ->when($status === 'void', fn($q) => $q->whereNotNull('voided_at'))
            ->when($startDate, fn($q) => $q->whereDate('paid_at', '>=', $startDate))
            ->when($endDate, fn($q) => $q->whereDate('paid_at', '<=', $endDate))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.spp.payments.index', compact('payments', 'search', 'method', 'status', 'startDate', 'endDate'));
    }

    public function create(Request $request): View
    {
        $studentId = $request->get('student_id');

        $students = Student::where('status', 'active')
            ->with('classroom')
            ->orderBy('full_name')
            ->get();

        $selectedStudent = null;
        $unpaidBills = collect();

        if ($studentId) {
            $selectedStudent = Student::with(['classroom', 'entryAcademicYear'])->findOrFail($studentId);
            $unpaidBills = SppBill::where('student_id', $selectedStudent->id)
                ->where('status', 'unpaid')
                ->orderBy('year')
                ->orderBy('month')
                ->get();
        }

        return view('admin.spp.payments.create', compact('students', 'selectedStudent', 'unpaidBills', 'studentId'));
    }

    public function store(Request $request, ReceiptNumberGenerator $generator): RedirectResponse
    {
        $validated = $request->validate([
            'student_id' => 'required|exists:students,id',
            'bill_ids' => 'required|array|min:1',
            'bill_ids.*' => 'exists:spp_bills,id',
            'method' => 'required|in:cash,transfer,qris',
            'paid_at' => 'required|date',
            'proof_file' => 'nullable|file|mimes:jpg,jpeg,png,pdf|max:2048',
            'note' => 'nullable|string|max:500',
        ], [
            'student_id.required' => 'Pilih santri yang melakukan pembayaran.',
            'bill_ids.required' => 'Pilih minimal satu bulan tagihan SPP untuk dibayar.',
            'bill_ids.min' => 'Pilih minimal satu bulan tagihan SPP untuk dibayar.',
            'method.required' => 'Pilih metode pembayaran (Tunai, Transfer, atau QRIS).',
            'paid_at.required' => 'Tanggal pembayaran wajib diisi.',
            'proof_file.max' => 'Ukuran berkas bukti pembayaran maksimal 2 MB.',
        ]);

        try {
            $payment = DB::transaction(function () use ($validated, $request, $generator) {
                $student = Student::findOrFail($validated['student_id']);
                $paidDate = Carbon::parse($validated['paid_at']);

                // Lock selected bills for update to prevent concurrent double payment
                $bills = SppBill::whereIn('id', $validated['bill_ids'])
                    ->lockForUpdate()
                    ->get();

                if ($bills->count() !== count($validated['bill_ids'])) {
                    throw new Exception('Data tagihan yang dipilih tidak valid.');
                }

                foreach ($bills as $bill) {
                    if ($bill->student_id !== $student->id) {
                        throw new Exception('Tagihan tidak sesuai dengan santri yang dipilih.');
                    }
                    if ($bill->status === 'paid') {
                        throw new Exception("Bulan {$bill->month_name} {$bill->year} sudah pernah dibayar sebelumnya.");
                    }
                }

                $totalAmount = $bills->sum('amount');
                $receiptNumber = $generator->generate($paidDate);

                // Handle file upload
                $proofPath = null;
                if ($request->hasFile('proof_file')) {
                    $proofPath = $request->file('proof_file')->store("spp_proofs/{$student->id}", 'local');
                }

                $payment = SppPayment::create([
                    'receipt_number' => $receiptNumber,
                    'student_id' => $student->id,
                    'total_amount' => $totalAmount,
                    'method' => $validated['method'],
                    'paid_at' => $paidDate,
                    'proof_path' => $proofPath,
                    'note' => $validated['note'] ?? null,
                    'received_by' => $request->user()->id,
                ]);

                // Update each bill to paid
                foreach ($bills as $bill) {
                    $bill->update([
                        'status' => 'paid',
                        'spp_payment_id' => $payment->id,
                        'paid_at' => now(),
                    ]);
                }

                return $payment;
            });

            return redirect()->route('admin.spp-payments.show', $payment)
                ->with('success', "Pembayaran SPP berhasil dicatat dengan No. Kwitansi {$payment->receipt_number}.");
        } catch (Exception $e) {
            return back()->withInput()->with('error', $e->getMessage());
        }
    }

    public function show(SppPayment $sppPayment): View
    {
        $sppPayment->load(['student.classroom', 'student.entryAcademicYear', 'receiver', 'voidedBy', 'bills']);

        return view('admin.spp.payments.show', compact('sppPayment'));
    }

    public function receipt(SppPayment $sppPayment)
    {
        if ($sppPayment->isVoided()) {
            abort(403, 'Kwitansi ini telah dibatalkan (void) dan tidak dapat dicetak.');
        }

        $sppPayment->load(['student.classroom', 'student.entryAcademicYear', 'receiver', 'bills']);
        $school = SchoolProfile::first();

        $pdf = Pdf::loadView('pdf.spp-receipt', compact('sppPayment', 'school'))
            ->setPaper('a5', 'landscape');

        return $pdf->stream("Kwitansi-{$sppPayment->receipt_number}.pdf");
    }

    public function void(Request $request, SppPayment $sppPayment): RedirectResponse
    {
        $validated = $request->validate([
            'void_reason' => 'required|string|max:500',
        ], [
            'void_reason.required' => 'Alasan pembatalan (void) pembayaran wajib diisi.',
        ]);

        if ($sppPayment->isVoided()) {
            return back()->with('error', 'Transaksi pembayaran ini sudah dibatalkan sebelumnya.');
        }

        DB::transaction(function () use ($sppPayment, $validated, $request) {
            // Lock payment and bills
            $payment = SppPayment::where('id', $sppPayment->id)->lockForUpdate()->first();
            $bills = SppBill::where('spp_payment_id', $payment->id)->lockForUpdate()->get();

            $payment->update([
                'voided_at' => now(),
                'voided_by' => $request->user()->id,
                'void_reason' => $validated['void_reason'],
            ]);

            // Revert all bills back to unpaid
            foreach ($bills as $bill) {
                $bill->update([
                    'status' => 'unpaid',
                    'spp_payment_id' => null,
                    'paid_at' => null,
                ]);
            }
        });

        return redirect()->route('admin.spp-payments.show', $sppPayment)
            ->with('success', "Pembayaran dengan No. Kwitansi {$sppPayment->receipt_number} berhasil dibatalkan (void). Tagihan terkait telah dikembalikan ke status Belum Lunas.");
    }

    public function proof(Request $request, SppPayment $sppPayment): StreamedResponse
    {
        if (!$sppPayment->proof_path || !Storage::disk('local')->exists($sppPayment->proof_path)) {
            abort(404, 'Berkas bukti pembayaran tidak ditemukan.');
        }

        return Storage::disk('local')->response($sppPayment->proof_path);
    }
}
