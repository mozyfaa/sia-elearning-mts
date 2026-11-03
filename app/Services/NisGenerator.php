<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Student;
use Carbon\Carbon;

class NisGenerator
{
    /**
     * Generate unique NIS with format: {4 digit start year}{4 digit sequence}
     * Example: 20260001
     */
    public function generate(AcademicYear $academicYear): string
    {
        $startYear = Carbon::parse($academicYear->start_date)->format('Y');

        // Query with lock inside an ongoing or new transaction
        $latestStudent = Student::where('nis', 'like', $startYear . '%')
            ->lockForUpdate()
            ->orderByDesc('nis')
            ->first();

        if ($latestStudent) {
            $lastSeq = (int) substr($latestStudent->nis, 4);
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return sprintf('%s%04d', $startYear, $nextSeq);
    }
}
