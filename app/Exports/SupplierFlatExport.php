<?php

namespace App\Exports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupplierFlatExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected Supplier $supplier) {}

    public function title(): string
    {
        return 'Export';
    }

    public function headings(): array
    {
        return [
            'supplier_name', 'contact', 'address', 'certification', 'layups_count',
            'layup_name', 'species', 'status', 'layers_count',
            'layer_order', 'thickness', 'width', 'angle',
        ];
    }

    public function array(): array
    {
        $rows        = [];
        $layupsCount = $this->supplier->layups->count();

        foreach ($this->supplier->layups as $l) {
            $layersCount = $l->layers->count();

            if ($l->layers->isEmpty()) {
                $rows[] = [
                    $this->supplier->name, $this->supplier->contact ?? '', $this->supplier->address ?? '', $this->supplier->certification ?? '', $layupsCount,
                    $l->name, $l->species ?? '', $l->status, $layersCount,
                    '', '', '', '',
                ];
                continue;
            }

            foreach ($l->layers->sortBy('layer_order') as $r) {
                $rows[] = [
                    $this->supplier->name, $this->supplier->contact ?? '', $this->supplier->address ?? '', $this->supplier->certification ?? '', $layupsCount,
                    $l->name, $l->species ?? '', $l->status, $layersCount,
                    $r->layer_order, $r->thickness, $r->width, $r->angle,
                ];
            }
        }

        return $rows;
    }
}
