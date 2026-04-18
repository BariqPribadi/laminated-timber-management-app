<?php

namespace App\Http\Requests\Layer;

use Illuminate\Foundation\Http\FormRequest;

class StoreStandaloneLayerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'layup_id'    => 'required|exists:clt_layups,id',
            'layer_order' => 'required|integer|min:1',
            'thickness'   => 'required|numeric|min:0',
            'width'       => 'required|numeric|min:0',
            'angle'       => 'required|numeric|min:0|max:360',
        ];
    }
}
