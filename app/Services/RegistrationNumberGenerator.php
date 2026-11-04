<?php

namespace App\Services;

use App\Models\PpdbRegistration;
use InvalidArgumentException;

class RegistrationNumberGenerator
{
    public function __construct(private NumberSequence $sequence) {}

    public function generate(?int $year = null): string
    {
        $year ??= now()->year;
        if ($year < 1000 || $year > 9999) {
            throw new InvalidArgumentException('Tahun harus terdiri dari empat digit.');
        }

        return $this->sequence->next(PpdbRegistration::class, 'registration_number', "PPDB-{$year}-");
    }
}
