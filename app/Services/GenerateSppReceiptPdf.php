<?php

namespace App\Services;

use App\Enums\SppBillStatus;
use App\Models\SchoolProfile;
use App\Models\SppPayment;
use Barryvdh\DomPDF\Facade\Pdf;
use Illuminate\Support\Facades\DB;

class GenerateSppReceiptPdf
{
    public function download(SppPayment $payment)
    {
        // Capture a consistent snapshot with the same first lock as payment/void.
        // Rendering happens after releasing locks.
        $payment = DB::transaction(function () use ($payment) {
            DB::table('migrations')->where('migration', '0001_01_01_000000_create_users_table')->lockForUpdate()->firstOrFail();
            $current = SppPayment::whereKey($payment->id)->lockForUpdate()->firstOrFail();
            $current->load(['student.classroom', 'receiver']);
            $current->setRelation('bills', $current->bills()->orderBy('year')->orderBy('month')->lockForUpdate()->get());
            $this->validatePayment($current);

            return $current;
        }, 3);
        $school = SchoolProfile::orderBy('id')->first() ?? new SchoolProfile;
        try {
            $response = Pdf::setOption([
                'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
                'allowedProtocols' => ['data://', 'file://'],
                'chroot' => [base_path('vendor/dompdf/dompdf/lib/fonts')],
                'defaultFont' => 'DejaVu Sans',
            ])->loadView('pdf.spp-receipt', ['sppPayment' => $payment, 'school' => $school])->setPaper('a5', 'landscape')
                ->download('Kwitansi-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $payment->receipt_number).'.pdf');
        } catch (\Throwable $e) {
            abort(503, 'Kwitansi belum dapat dibuat. Silakan coba lagi.');
        }
        // Catch a void committed while the renderer was running.
        abort_if(SppPayment::whereKey($payment->id)->whereNotNull('voided_at')->exists(), 403, 'Kwitansi telah dibatalkan.');

        return $response->withHeaders(['Cache-Control' => 'private, no-store, max-age=0', 'X-Content-Type-Options' => 'nosniff']);
    }

    private function validatePayment(SppPayment $payment): void
    {
        abort_unless($payment->canBePrinted(), 403, 'Kwitansi telah dibatalkan.');
        abort_unless($payment->student && $payment->bills->isNotEmpty()
            && ! $payment->bills->contains(fn ($bill) => $bill->student_id !== $payment->student_id || $bill->status !== SppBillStatus::PAID || $bill->spp_payment_id !== $payment->id)
            && (int) $payment->bills->sum('amount') === $payment->total_amount, 409, 'Data pembayaran belum konsisten. Hubungi pengelola.');
    }
}
