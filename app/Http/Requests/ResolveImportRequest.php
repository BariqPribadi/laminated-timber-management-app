<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ResolveImportRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'resolutions'            => 'required|array|min:1',
            'resolutions.*.supplier' => 'required|string',
            'resolutions.*.layup'    => 'required|string',
            'resolutions.*.decision' => 'required|in:keep,accept',
        ];
    }
}
