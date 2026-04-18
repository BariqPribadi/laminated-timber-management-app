<?php

namespace App\Exports\Sheets;

use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LayupInfoSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected CltLayup $layup) {}

    public function title(): string
    {
        return 'Layup';
    }

    public function headings(): array
    {
        return ['layup_name', 'supplier_name', 'species', 'status', 'layers_count'];
    }

    public function array(): array
    {
        return [[
            $this->layup->name,
            $this->layup->supplier->name,
            $this->layup->species ?? '',
            $this->layup->status,
            $this->layup->layers->count(),
        ]];
    }
}
