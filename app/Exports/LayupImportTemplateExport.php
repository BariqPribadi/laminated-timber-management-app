<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

class LayupImportTemplateExport implements FromArray, WithHeadings, WithTitle, WithStyles
{
    public function title(): string
    {
        return 'Layup Import Template';
    }

    public function headings(): array
    {
        return ['supplier_name', 'layup_name', 'species', 'status', 'layer_order', 'thickness', 'width', 'angle'];
    }

    public function array(): array
    {
        return [
            ['any', 'Layup A', 'Pine', 'active', 1, 40, 1200, 0],
            ['any', 'Layup A', 'Pine', 'active', 2, 35, 1200, 90],
            ['any', 'Layup B', 'Oak',  'draft',  1, 50, 1000, 0],
        ];
    }

    public function styles(Worksheet $sheet): array
    {
        return [
            1 => ['font' => ['bold' => true]],
        ];
    }
}
