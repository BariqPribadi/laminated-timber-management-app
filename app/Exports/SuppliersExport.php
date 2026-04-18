<?php

namespace App\Exports;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;

class SuppliersExport implements FromArray, WithHeadings
{
    public function headings(): array
    {
        return ['supplier_name', 'contact', 'address', 'certification', 'layups_count', 'layup_name', 'species', 'status', 'layers_count', 'layer_order', 'thickness', 'width', 'angle'];
    }

    public function array(): array
    {
        $rows      = [];
        $suppliers = Supplier::with(['layups.layers' => fn ($q) => $q->orderBy('layer_order')])->latest()->get();

        foreach ($suppliers as $s) {
            $layupsCount = $s->layups->count();

            if ($s->layups->isEmpty()) {
                $rows[] = [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $layupsCount, '', '', '', '', '', '', '', ''];
                continue;
            }

            foreach ($s->layups as $l) {
                $layersCount = $l->layers->count();

                if ($l->layers->isEmpty()) {
                    $rows[] = [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $layupsCount, $l->name, $l->species ?? '', $l->status, $layersCount, '', '', '', ''];
                    continue;
                }

                foreach ($l->layers as $r) {
                    $rows[] = [$s->name, $s->contact ?? '', $s->address ?? '', $s->certification ?? '', $layupsCount, $l->name, $l->species ?? '', $l->status, $layersCount, $r->layer_order, $r->thickness, $r->width, $r->angle];
                }
            }
        }

        return $rows;
    }
}
