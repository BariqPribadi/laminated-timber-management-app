<?php

namespace App\Exports;

use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class LayupFlatExport implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected CltLayup $layup) {}

    public function title(): string
    {
        return 'Export';
    }

    public function headings(): array
    {
        return [
            'layup_name', 'supplier_name', 'species', 'status', 'layers_count',
            'layer_order', 'thickness', 'width', 'angle',
        ];
    }

    public function array(): array
    {
        $rows        = [];
        $layersCount = $this->layup->layers->count();

        if ($this->layup->layers->isEmpty()) {
            return [[
                $this->layup->name, $this->layup->supplier->name, $this->layup->species ?? '', $this->layup->status, $layersCount,
                '', '', '', '',
            ]];
        }

        foreach ($this->layup->layers as $r) {
            $rows[] = [
                $this->layup->name, $this->layup->supplier->name, $this->layup->species ?? '', $this->layup->status, $layersCount,
                $r->layer_order, $r->thickness, $r->width, $r->angle,
            ];
        }

        return $rows;
    }
}
