<?php

namespace App\Exports;

class PpdbRegistrationsExport extends ReportSheet
{
    public function __construct(array $filters = [])
    {
        parent::__construct('ppdb', $filters);
    }
}
