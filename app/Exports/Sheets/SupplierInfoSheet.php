<?php

namespace App\Exports\Sheets;

use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithTitle;

class SupplierInfoSheet implements FromArray, WithHeadings, WithTitle
{
    public function __construct(protected Supplier $supplier) {}

    public function title(): string
    {
        return 'Supplier';
    }

    public function headings(): array
    {
        return ['supplier_name', 'contact', 'address', 'certification', 'layups_count'];
    }

    public function array(): array
    {
        return [[
            $this->supplier->name,
            $this->supplier->contact ?? '',
            $this->supplier->address ?? '',
            $this->supplier->certification ?? '',
            $this->supplier->layups->count(),
        ]];
    }
}
