<?php

namespace App\Services;

use App\Models\PpdbRegistration;
use Carbon\Carbon;

class RegistrationNumberGenerator
{
    /**
     * Generate unique PPDB registration number with format: PPDB-{tahun}-{seq4}
     * Example: PPDB-2026-0001
     */
    public function generate(?int $year = null): string
    {
        $year = $year ?? Carbon::now()->year;
        $prefix = "PPDB-{$year}-";

        $latestRegistration = PpdbRegistration::where('registration_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('registration_number')
            ->first();

        if ($latestRegistration) {
            $lastSeq = (int) substr($latestRegistration->registration_number, strlen($prefix));
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }
}
