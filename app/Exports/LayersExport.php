<?php

namespace App\Exports;

use App\Models\CltLayer;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;

class LayersExport implements FromCollection, WithHeadings, WithMapping
{
    public function collection()
    {
        return CltLayer::with(['layup.supplier'])->orderBy('layer_order')->get();
    }

    public function headings(): array
    {
        return ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle'];
    }

    public function map($l): array
    {
        return [
            $l->layup->name,
            $l->layup->supplier->name,
            $l->layer_order,
            $l->thickness,
            $l->width,
            $l->angle,
        ];
    }
}
