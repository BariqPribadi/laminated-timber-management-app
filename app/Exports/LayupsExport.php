<?php

namespace App\Exports;

use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class LayupsExport implements FromArray, WithHeadings
{
    public function __construct(private ?int $supplierId = null) {}

    public function headings(): array
    {
        return ['layup_name', 'supplier_name', 'species', 'status', 'layers_count', 'layer_order', 'thickness', 'width', 'angle'];
    }

    public function array(): array
    {
        $rows   = [];
        $layups = CltLayup::with(['supplier', 'layers' => fn ($q) => $q->orderBy('layer_order')])
            ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
            ->latest()->get();

        foreach ($layups as $l) {
            $layersCount = $l->layers->count();

            if ($l->layers->isEmpty()) {
                $rows[] = [$l->name, $l->supplier->name, $l->species ?? '', $l->status, $layersCount, '', '', '', ''];
                continue;
            }

            foreach ($l->layers as $r) {
                $rows[] = [$l->name, $l->supplier->name, $l->species ?? '', $l->status, $layersCount, $r->layer_order, $r->thickness, $r->width, $r->angle];
            }
        }

        return $rows;
    }
}
