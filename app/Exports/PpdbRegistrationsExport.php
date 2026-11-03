<?php

namespace App\Exports;

use App\Models\PpdbRegistration;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class PpdbRegistrationsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle
{
    protected ?int $academicYearId;
    protected ?int $waveId;
    protected ?int $trackId;
    protected ?string $status;
    protected int $rowNumber = 0;

    public function __construct(?int $academicYearId = null, ?int $waveId = null, ?int $trackId = null, ?string $status = null)
    {
        $this->academicYearId = $academicYearId;
        $this->waveId = $waveId;
        $this->trackId = $trackId;
        $this->status = $status;
    }

    public function collection()
    {
        return PpdbRegistration::with(['wave', 'track', 'classroom', 'academicYear'])
            ->when($this->academicYearId, fn($q) => $q->where('academic_year_id', $this->academicYearId))
            ->when($this->waveId, fn($q) => $q->where('ppdb_wave_id', $this->waveId))
            ->when($this->trackId, fn($q) => $q->where('ppdb_track_id', $this->trackId))
            ->when($this->status, fn($q) => $q->where('status', $this->status))
            ->orderByDesc('created_at')
            ->get();
    }

    public function headings(): array
    {
        return [
            'No',
            'No. Pendaftaran',
            'Tanggal Daftar',
            'Nama Lengkap',
            'NISN',
            'NIK',
            'Jenis Kelamin',
            'Tempat Lahir',
            'Tanggal Lahir',
            'Asal Sekolah',
            'Gelombang',
            'Jalur',
            'Status PPDB',
            'Kelas Penempatan',
        ];
    }

    public function map($reg): array
    {
        $this->rowNumber++;

        return [
            $this->rowNumber,
            $reg->registration_number,
            $reg->created_at ? $reg->created_at->format('d/m/Y H:i') : '-',
            $reg->full_name,
            $reg->nisn,
            $reg->nik,
            $reg->gender === 'L' ? 'Laki-laki' : 'Perempuan',
            $reg->birth_place,
            $reg->birth_date ? $reg->birth_date->format('d/m/Y') : '-',
            $reg->previous_school,
            $reg->wave->name ?? '-',
            $reg->track->name ?? '-',
            $reg->status->label(),
            $reg->classroom ? 'Kelas ' . $reg->classroom->name : '-',
        ];
    }

    public function title(): string
    {
        return 'Rekap Pendaftar PPDB';
    }
}
