<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LayerImportTemplateExport implements FromArray, WithHeadings, WithTitle, WithStyles
{
    public function title(): string
    {
        return 'Layer Import Template';
    }

    public function headings(): array
    {
        return ['layer_order', 'thickness', 'width', 'angle'];
    }

    public function array(): array
    {
        return [
            [1, 40, 1200, 0],
            [2, 35, 1200, 90],
            [3, 40, 1000, 0],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
