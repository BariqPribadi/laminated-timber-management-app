<?php

namespace App\Exports\Sheets;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromCollection;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupplierLayupsSheet implements FromCollection, WithHeadings, WithMapping, WithTitle
{
    public function __construct(protected Supplier $supplier) {}

    public function title(): string
    {
        return 'Layups';
    }

    public function headings(): array
    {
        return ['layup_name', 'species', 'status', 'layers_count'];
    }

    public function collection()
    {
        return $this->supplier->layups->loadCount('layers');
    }

    public function map($layup): array
    {
        return [
            $layup->name,
            $layup->species ?? '',
            $layup->status,
            $layup->layers_count,
        ];
    }
}
