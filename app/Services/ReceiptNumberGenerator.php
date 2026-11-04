<?php

namespace App\Services;

use App\Models\SppPayment;
use Carbon\Carbon;

class ReceiptNumberGenerator
{
    public function __construct(private NumberSequence $sequence) {}

    public function generate(?Carbon $date = null): string
    {
        $date ??= Carbon::now();

        return $this->sequence->next(SppPayment::class, 'receipt_number', 'KW/'.$date->format('Y/m').'/');
    }
}
