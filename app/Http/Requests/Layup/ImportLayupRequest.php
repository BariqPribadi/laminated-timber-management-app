<?php

namespace App\Http\Requests\Layup;

use Illuminate\Foundation\Http\FormRequest;

class ImportLayupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file'              => 'required|file|mimes:json,csv,xlsx,xls|max:10240',
            'supplier_id'       => 'nullable|exists:suppliers,id',
            'conflict_strategy' => 'required|in:duplicate,overwrite,resolve',
            'dry_run'           => 'nullable|boolean',
        ];
    }
}
