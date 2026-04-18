<?php

namespace App\Exports;

use App\Models\CltLayer;
use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class LayupsFullExport implements WithMultipleSheets
{
    public function __construct(private ?int $supplierId = null) {}

    public function sheets(): array
    {
        $supplierId = $this->supplierId;

        return [
            new class($supplierId) implements FromArray, WithHeadings, WithTitle {
                public function __construct(private ?int $supplierId) {}

                public function title(): string { return 'Layups'; }

                public function headings(): array
                {
                    return ['layup_name', 'supplier_name', 'species', 'status', 'layers_count'];
                }

                public function array(): array
                {
                    return CltLayup::with('supplier')
                        ->withCount('layers')
                        ->when($this->supplierId, fn ($q) => $q->where('supplier_id', $this->supplierId))
                        ->latest()->get()
                        ->map(fn ($l) => [$l->name, $l->supplier->name, $l->species ?? '', $l->status, $l->layers_count])
                        ->toArray();
                }
            },

            new class($supplierId) implements FromArray, WithHeadings, WithTitle {
                public function __construct(private ?int $supplierId) {}

                public function title(): string { return 'Layers'; }

                public function headings(): array
                {
                    return ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle'];
                }

                public function array(): array
                {
                    return CltLayer::with('layup.supplier')
                        ->when($this->supplierId, fn ($q) => $q->whereHas('layup', fn ($q) => $q->where('supplier_id', $this->supplierId)))
                        ->orderBy('layup_id')->orderBy('layer_order')->get()
                        ->map(fn ($r) => [$r->layup->name, $r->layup->supplier->name, $r->layer_order, $r->thickness, $r->width, $r->angle])
                        ->toArray();
                }
            },
        ];
    }
}
