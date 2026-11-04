<?php

namespace App\Services;

use App\Models\AcademicYear;
use App\Models\Student;

class NisGenerator
{
    public function __construct(private NumberSequence $sequence) {}

    public function generate(AcademicYear $academicYear): string
    {
        return $this->sequence->next(Student::class, 'nis', $academicYear->start_date->format('Y'));
    }
}
