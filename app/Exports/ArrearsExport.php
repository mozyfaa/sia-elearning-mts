<?php

namespace App\Exports;

use App\Models\Student;
use Carbon\Carbon;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class ArrearsExport implements FromCollection, WithHeadings, WithMapping, ShouldAutoSize, WithTitle
{
    protected ?int $classroomId;
    protected ?int $academicYearId;
    protected int $rowNumber = 0;

    public function __construct(?int $classroomId = null, ?int $academicYearId = null)
    {
        $this->classroomId = $classroomId;
        $this->academicYearId = $academicYearId;
    }

    public function collection()
    {
        $today = Carbon::today();

        $students = Student::where('status', 'active')
            ->when($this->classroomId, fn($q) => $q->where('classroom_id', $this->classroomId))
            ->when($this->academicYearId, fn($q) => $q->where('entry_academic_year_id', $this->academicYearId))
            ->with(['classroom', 'sppBills' => function ($q) use ($today) {
                $q->where('status', 'unpaid')
                    ->where('due_date', '<', $today)
                    ->orderBy('year')
                    ->orderBy('month');
            }])
            ->get();

        // Only keep students who have at least 1 overdue bill
        return $students->filter(fn($st) => $st->sppBills->isNotEmpty());
    }

    public function headings(): array
    {
        return [
            'No',
            'NIS',
            'Nama Lengkap Santri',
            'Kelas',
            'Jumlah Bulan Menunggak',
            'Rincian Bulan Menunggak',
            'Total Tunggakan (Rp)',
            'Nama Orang Tua / Wali',
            'Nomor HP Orang Tua',
        ];
    }

    public function map($student): array
    {
        $this->rowNumber++;

        $overdueBills = $student->sppBills;
        $months = $overdueBills->map(fn($b) => "{$b->month_name} {$b->year}")->join(', ');
        $totalOverdue = $overdueBills->sum('amount');

        return [
            $this->rowNumber,
            $student->nis,
            $student->full_name,
            'Kelas ' . ($student->classroom->name ?? '-'),
            $overdueBills->count() . ' Bulan',
            $months,
            $totalOverdue,
            $student->parent_name ?? '-',
            $student->parent_phone ?? '-',
        ];
    }

    public function title(): string
    {
        return 'Daftar Tunggakan SPP';
    }
}
