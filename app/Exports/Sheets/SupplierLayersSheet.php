<?php

namespace App\Exports\Sheets;

use App\Models\CltLayer;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupplierLayersSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(protected Supplier $supplier) {}

    public function title(): string
    {
        return 'Layers';
    }

    public function headings(): array
    {
        return ['layup_name', 'layer_order', 'thickness', 'width', 'angle'];
    }

    public function collection()
    {
        return CltLayer::whereIn('layup_id', $this->supplier->layups->pluck('id'))
            ->with('layup')
            ->orderBy('layup_id')
            ->orderBy('layer_order')
            ->get();
    }

    public function map($layer): array
    {
        return [
            $layer->layup->name,
            $layer->layer_order,
            $layer->thickness,
            $layer->width,
            $layer->angle,
        ];
    }
}
