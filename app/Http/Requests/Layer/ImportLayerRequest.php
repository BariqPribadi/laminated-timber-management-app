<?php

namespace App\Http\Requests\Layer;

use Illuminate\Foundation\Http\FormRequest;

class ImportLayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'file'              => 'required|file|mimes:json,csv,xlsx,xls|max:10240',
            'layup_id'          => 'nullable|exists:clt_layups,id',
            'conflict_strategy' => 'required|in:overwrite,skip,resolve',
        ];
    }
}
