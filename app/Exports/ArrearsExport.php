<?php

namespace App\Exports;

class ArrearsExport extends ReportSheet
{
    public function __construct(array $filters = [])
    {
        parent::__construct('arrears', $filters);
    }
}
