<?php

namespace App\Http\Requests\Layup;

use Illuminate\Foundation\Http\FormRequest;

class StoreStandaloneLayupRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'supplier_id' => 'required|exists:suppliers,id',
            'name'        => 'required|string|max:255',
            'species'     => 'nullable|string|max:255',
            'status'      => 'required|in:active,draft,archived',
        ];
    }
}
