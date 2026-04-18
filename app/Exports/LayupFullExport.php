<?php

namespace App\Exports;

use App\Exports\Sheets\LayupInfoSheet;
use App\Exports\Sheets\LayupLayersSheet;
use App\Models\CltLayup;
use Maatwebsite\Excel\Concerns\WithMultipleSheets;

class LayupFullExport implements WithMultipleSheets
{
    public function __construct(protected CltLayup $layup) {}

    public function sheets(): array
    {
        return [
            new LayupInfoSheet($this->layup),
            new LayupLayersSheet($this->layup),
        ];
    }
}
