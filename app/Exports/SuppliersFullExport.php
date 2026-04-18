<?php

namespace App\Exports;

use App\Models\CltLayer;
use App\Models\CltLayup;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;
use Maatwebsite\Excel\Concerns\WithTitle;

class SuppliersFullExport implements WithMultipleSheets
{
    public function sheets(): array
    {
        return [
            new class implements FromArray, WithHeadings, WithTitle {
                public function title(): string { return 'Suppliers'; }
                public function headings(): array
                {
                    return ['supplier_name', 'contact', 'address', 'certification', 'layups_count'];
                }
                public function array(): array
                {
                    return Supplier::withCount('layups')->latest()->get()
                        ->map(fn ($s) => [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $s->layups_count])
                        ->toArray();
                }
            },

            new class implements FromArray, WithHeadings, WithTitle {
                public function title(): string { return 'Layups'; }
                public function headings(): array
                {
                    return ['layup_name', 'supplier_name', 'species', 'status', 'layers_count'];
                }
                public function array(): array
                {
                    return CltLayup::with('supplier')->withCount('layers')->latest()->get()
                        ->map(fn ($l) => [$l->name, $l->supplier->name, $l->species ?? '', $l->status, $l->layers_count])
                        ->toArray();
                }
            },

            new class implements FromArray, WithHeadings, WithTitle {
                public function title(): string { return 'Layers'; }
                public function headings(): array
                {
                    return ['layup_name', 'supplier_name', 'layer_order', 'thickness', 'width', 'angle'];
                }
                public function array(): array
                {
                    return CltLayer::with('layup.supplier')->orderBy('layup_id')->orderBy('layer_order')->get()
                        ->map(fn ($r) => [$r->layup->name, $r->layup->supplier->name, $r->layer_order, $r->thickness, $r->width, $r->angle])
                        ->toArray();
                }
            },
        ];
    }
}
