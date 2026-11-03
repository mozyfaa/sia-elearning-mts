<?php

namespace App\Services;

use App\Models\SppPayment;
use Carbon\Carbon;

class ReceiptNumberGenerator
{
    /**
     * Generate unique SPP receipt number with format: KW/{YYYY}/{MM}/{seq4}
     * Example: KW/2026/07/0001
     */
    public function generate(?Carbon $date = null): string
    {
        $date = $date ?? Carbon::now();
        $year = $date->format('Y');
        $month = $date->format('m');
        $prefix = "KW/{$year}/{$month}/";

        $latestPayment = SppPayment::where('receipt_number', 'like', $prefix . '%')
            ->lockForUpdate()
            ->orderByDesc('receipt_number')
            ->first();

        if ($latestPayment) {
            $lastSeq = (int) substr($latestPayment->receipt_number, strlen($prefix));
            $nextSeq = $lastSeq + 1;
        } else {
            $nextSeq = 1;
        }

        return sprintf('%s%04d', $prefix, $nextSeq);
    }
}
