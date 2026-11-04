<?php

namespace App\Exports;

class SppPaymentsExport extends ReportSheet
{
    public function __construct(array $filters = [])
    {
        parent::__construct('payments', $filters);
    }
}
