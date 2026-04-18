<?php

namespace App\Exports;

use App\Exports\Sheets\SupplierInfoSheet;
use App\Exports\Sheets\SupplierLayersSheet;
use App\Exports\Sheets\SupplierLayupsSheet;
use App\Models\Supplier;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class SupplierFullExport implements WithMultipleSheets
{
    public function __construct(protected Supplier $supplier) {}

    public function sheets(): array
    {
        return [
            new SupplierInfoSheet($this->supplier),
            new SupplierLayupsSheet($this->supplier),
            new SupplierLayersSheet($this->supplier),
        ];
    }
}
