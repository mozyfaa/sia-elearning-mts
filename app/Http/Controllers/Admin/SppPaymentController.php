<?php

namespace App\Http\Controllers\Admin;

use App\Http\Controllers\Controller;
use App\Http\Requests\Admin\SppOperationRequest;
use App\Http\Requests\Admin\VoidSppPaymentRequest;
use App\Models\SppBill;
use App\Models\SppPayment;
use App\Models\Student;
use App\Services\GenerateSppReceiptPdf;
use App\Services\RecordSppPayment;
use App\Services\VoidSppPayment;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Illuminate\View\View;
use Symfony\Component\HttpFoundation\StreamedResponse;

class SppPaymentController extends Controller
{
    public function index(Request $request): View
    {
        $request->validate(['search' => 'nullable|string|max:150', 'method' => 'nullable|in:cash,transfer,qris', 'status' => 'nullable|in:valid,void', 'start_date' => 'nullable|date_format:Y-m-d', 'end_date' => 'nullable|date_format:Y-m-d']);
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
            ->when($method, fn ($q) => $q->where('method', $method))
            ->when($status === 'valid', fn ($q) => $q->whereNull('voided_at'))
            ->when($status === 'void', fn ($q) => $q->whereNotNull('voided_at'))
            ->when($startDate, fn ($q) => $q->whereDate('paid_at', '>=', $startDate))
            ->when($endDate, fn ($q) => $q->whereDate('paid_at', '<=', $endDate))
            ->orderByDesc('paid_at')
            ->orderByDesc('id')
            ->paginate(15)
            ->withQueryString();

        return view('admin.spp.payments.index', compact('payments', 'search', 'method', 'status', 'startDate', 'endDate'));
    }

    public function create(Request $request): View
    {
        $request->validate(['student_id' => 'nullable|integer|exists:students,id', 'search' => 'nullable|string|max:150']);
        $studentId = $request->get('student_id');

        $students = Student::query()
            ->with('classroom')
            ->when($request->filled('search'), fn ($q) => $q->where(fn ($q) => $q->where('full_name', 'like', '%'.$request->input('search').'%')->orWhere('nis', 'like', '%'.$request->input('search').'%')))
            ->orderBy('full_name')->limit(50)->get();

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

    public function store(SppOperationRequest $request, RecordSppPayment $service): RedirectResponse
    {
        $payment = $service->record($request->validated(), $request->user()->id, $request->file('proof_file'));

        return to_route('admin.spp-payments.show', $payment)->with('success', 'Pembayaran berhasil dicatat dengan nomor '.$payment->receipt_number);
    }

    public function show(SppPayment $sppPayment): View
    {
        $sppPayment->load(['student.classroom', 'student.entryAcademicYear', 'receiver', 'voidedBy', 'bills']);

        return view('admin.spp.payments.show', compact('sppPayment'));
    }

    public function void(VoidSppPaymentRequest $request, SppPayment $sppPayment, VoidSppPayment $service): RedirectResponse
    {
        $service->void($sppPayment, $request->user(), $request->validated('void_reason'));

        return to_route('admin.spp-payments.show', $sppPayment)->with('success', 'Pembayaran dibatalkan. Seluruh tagihan terkait kembali belum lunas.');
    }

    public function receipt(SppPayment $sppPayment, GenerateSppReceiptPdf $pdf)
    {
        return $pdf->download($sppPayment);
    }

    public function proof(Request $request, SppPayment $sppPayment): StreamedResponse
    {
        abort_if($request->hasAny(['path', 'file_path']), 404);
        $path = $sppPayment->proof_path;
        abort_unless($path && preg_match('~^spp_proofs/'.preg_quote((string) $sppPayment->student_id, '~').'/[a-zA-Z0-9_-]+\\.(jpg|jpeg|png|pdf)$~', $path) && Storage::disk('local')->exists($path), 404, 'Bukti tidak tersedia.');
        $mime = Storage::disk('local')->mimeType($path);
        abort_unless(in_array($mime, ['image/jpeg', 'image/png', 'application/pdf'], true), 415);

        return Storage::disk('local')->response($path, 'bukti.'.match ($mime) {
            'application/pdf' => 'pdf','image/png' => 'png',default => 'jpg'
        }, ['Content-Type' => $mime, 'Cache-Control' => 'private, no-store', 'X-Content-Type-Options' => 'nosniff', 'Content-Security-Policy' => "default-src 'none'; sandbox"]);
    }
}
