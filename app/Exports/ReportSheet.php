<?php

namespace App\Exports;

use App\Services\ReportData;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\WithColumnFormatting;
use Maatwebsite\Excel\Concerns\WithColumnWidths;
use Maatwebsite\Excel\Concerns\WithCustomValueBinder;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use Maatwebsite\Excel\DefaultValueBinder;
use PhpOffice\PhpSpreadsheet\Cell\Cell;
use PhpOffice\PhpSpreadsheet\Cell\Coordinate;
use PhpOffice\PhpSpreadsheet\Cell\DataType;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class ReportSheet extends DefaultValueBinder implements FromQuery, WithColumnFormatting, WithColumnWidths, WithCustomValueBinder, WithHeadings, WithMapping, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(public string $type, public array $filters = []) {}

    public function query(): Builder
    {
        return app(ReportData::class)->query($this->type, $this->filters);
    }

    public function map($row): array
    {
        return app(ReportData::class)->row($this->type, $row, $this->filters, true);
    }

    public function headings(): array
    {
        $data = app(ReportData::class);

        return [[$this->title()], [$data->definition($this->type)], ['Filter: '.$data->filterSummary($this->filters).' | Ringkasan: '.collect($data->summary($this->type, $this->filters))->map(fn ($value, $label) => $label.': '.number_format($value, 0, ',', '.'))->implode('; ')], $data->headings($this->type)];
    }

    public function title(): string
    {
        return match ($this->type) {
            'payments' => 'Pembayaran','ppdb' => 'Pendaftar PPDB','arrears' => 'Tunggakan','bills' => 'Tagihan',default => 'Ringkasan Siswa'
        };
    }

    public function columnFormats(): array
    {
        return match ($this->type) {
            'payments' => ['B' => 'yyyy-mm-dd', 'K' => 'yyyy-mm-dd hh:mm', 'G' => '#,##0', 'H' => '#,##0'],
            'ppdb' => ['H' => 'yyyy-mm-dd hh:mm', 'I' => 'yyyy-mm-dd hh:mm', 'J' => 'yyyy-mm-dd hh:mm'],
            'arrears' => ['G' => '#,##0'],
            'bills' => ['D' => '#,##0', 'E' => 'yyyy-mm-dd'],
            default => [],
        };
    }

    public function columnWidths(): array
    {
        $widths = [];
        foreach (app(ReportData::class)->headings($this->type) as $index => $heading) {
            $widths[Coordinate::stringFromColumnIndex($index + 1)] = 24;
        }

        return $widths;
    }

    public function styles(Worksheet $sheet): array
    {
        $last = Coordinate::stringFromColumnIndex(count(app(ReportData::class)->headings($this->type)));
        foreach ([1, 2, 3] as $row) {
            $sheet->mergeCells("A{$row}:{$last}{$row}");
        }
        $sheet->getRowDimension(2)->setRowHeight(34);
        $sheet->getRowDimension(3)->setRowHeight(48);
        $sheet->getRowDimension(4)->setRowHeight(36);
        $sheet->freezePane('A5');
        $sheet->setAutoFilter('A4:'.$last.$sheet->getHighestRow());

        return [
            1 => ['font' => ['bold' => true, 'size' => 16]],
            2 => ['alignment' => ['wrapText' => true]],
            3 => ['alignment' => ['wrapText' => true]],
            4 => ['alignment' => ['wrapText' => true], 'font' => ['bold' => true], 'fill' => ['fillType' => 'solid', 'startColor' => ['rgb' => 'D1FAE5']]],
        ];
    }

    public function bindValue(Cell $cell, mixed $value): bool
    {
        if (is_string($value)) {
            $cell->setValueExplicit($value, DataType::TYPE_STRING);

            return true;
        }

        return parent::bindValue($cell, $value);
    }
}
