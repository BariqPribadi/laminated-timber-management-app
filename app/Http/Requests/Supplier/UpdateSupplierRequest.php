<?php

namespace App\Http\Requests\Supplier;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSupplierRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'name'          => 'required|string|max:255',
            'contact'       => 'nullable|string|max:255',
            'address'       => 'nullable|string|max:500',
            'certification' => 'nullable|string|max:255',
        ];
    }
}
