<?php

namespace App\Services;

use App\Enums\PpdbRegistrationStatus;
use App\Models\PpdbRegistration;
use App\Models\SchoolProfile;
use Barryvdh\DomPDF\Facade\Pdf;

class GeneratePpdbProofPdf
{
    public function download(PpdbRegistration $registration)
    {
        $registration->load(['academicYear', 'wave', 'track']);
        abort_unless($registration->submitted_at && $registration->status !== PpdbRegistrationStatus::PENDING_DOCUMENTS, 403, 'Bukti tersedia setelah pendaftaran dikirim untuk verifikasi.');
        $school = SchoolProfile::orderBy('id')->first() ?? new SchoolProfile;
        try {
            $response = Pdf::setOption([
                'isRemoteEnabled' => false, 'isPhpEnabled' => false, 'isJavascriptEnabled' => false,
                'allowedProtocols' => ['data://', 'file://'],
                'chroot' => [base_path('vendor/dompdf/dompdf/lib/fonts')],
                'defaultFont' => 'DejaVu Sans',
            ])->loadView('pdf.registration-proof', compact('registration', 'school'))->setPaper('a4', 'portrait')
                ->download('Bukti-PPDB-'.preg_replace('/[^A-Za-z0-9_-]/', '-', $registration->registration_number).'.pdf');
        } catch (\Throwable $e) {
            abort(503, 'Dokumen belum dapat dibuat. Silakan coba lagi.');
        }

        return $response->withHeaders(['Cache-Control' => 'private, no-store, max-age=0', 'X-Content-Type-Options' => 'nosniff']);
    }
}
