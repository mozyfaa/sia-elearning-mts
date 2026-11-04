<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\Export;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class StudentReportExport implements Export, WithMultipleSheets
{
    public function __construct(private int $studentId) {}

    public function sheets(): array
    {
        $filters = ['student_id' => $this->studentId];

        return [new ReportSheet('students', $filters), new ReportSheet('bills', $filters), new ReportSheet('payments', $filters + ['status' => 'all'])];
    }
}
