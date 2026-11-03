<?php

namespace App\Exports;

use App\Models\SppPayment;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SppPaymentsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle
{
    protected ?string $startDate;
    protected ?string $endDate;
    protected ?string $method;
    protected int $rowNumber = 0;

    public function __construct(?string $startDate = null, ?string $endDate = null, ?string $method = null)
    {
        $this->startDate = $startDate;
        $this->endDate = $endDate;
        $this->method = $method;
    }

    public function collection()
    {
        return SppPayment::with(['student.classroom', 'receiver', 'bills'])
            ->when($this->startDate, fn($q) => $q->whereDate('paid_at', '>=', $this->startDate))
            ->when($this->endDate, fn($q) => $q->whereDate('paid_at', '<=', $this->endDate))
            ->when($this->method, fn($q) => $q->where('method', $this->method))
            ->orderByDesc('paid_at')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'No. Kwitansi',
            'Tanggal Bayar',
            'NIS',
            'Nama Santri',
            'Kelas',
            'Bulan yang Dibayar',
            'Total Bayar (Rp)',
            'Metode',
            'Petugas Kasir',
            'Status',
        ];
    }

    public function map($payment): array
    {
        $this->rowNumber++;

        $months = $payment->bills->map(fn($b) => "{$b->month_name} {$b->year}")->join(', ');

        return [
            $this->rowNumber,
            $payment->receipt_number,
            $payment->paid_at ? $payment->paid_at->format('d/m/Y') : '-',
            $payment->student->nis ?? '-',
            $payment->student->full_name ?? '-',
            'Kelas ' . ($payment->student->classroom->name ?? '-'),
            $months,
            $payment->total_amount,
            $payment->method->label(),
            $payment->receiver->name ?? '-',
            $payment->isVoided() ? 'Dibatalkan (Void)' : 'Sah / Berhasil',
        ];
    }

    public function title(): string
    {
        return 'Rekap Pembayaran SPP';
    }
}
