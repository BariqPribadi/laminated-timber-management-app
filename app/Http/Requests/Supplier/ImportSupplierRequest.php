<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;

class ImportSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file'              => 'required|file|mimes:json,csv,xlsx,xls|max:10240',
            'conflict_strategy' => 'required|in:duplicate,overwrite,resolve',
            'dry_run'           => 'nullable|boolean',
        ];
    }
}
