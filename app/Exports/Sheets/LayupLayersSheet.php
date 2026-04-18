<?php

namespace App\Exports\Sheets;

use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class LayupLayersSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(protected CltLayup $layup) {}

    public function title(): string
    {
        return 'Layers';
    }

    public function headings(): array
    {
        return ['layer_order', 'thickness', 'width', 'angle'];
    }

    public function collection()
    {
        return $this->layup->layers()->orderBy('layer_order')->get();
    }

    public function map($layer): array
    {
        return [
            $layer->layer_order,
            $layer->thickness,
            $layer->width,
            $layer->angle,
        ];
    }
}
