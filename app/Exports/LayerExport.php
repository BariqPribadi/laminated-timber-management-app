<?php

namespace App\Exports;

use App\Models\CltLayer;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LayerExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected CltLayer $layer) {}

    public function title(): string
    {
        return 'Layer';
    }

    public function headings(): array
    {
        return ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle'];
    }

    public function array(): array
    {
        return [[
            $this->layer->layup->name,
            $this->layer->layup->supplier->name,
            $this->layer->layer_order,
            $this->layer->thickness,
            $this->layer->width,
            $this->layer->angle,
        ]];
    }
}
