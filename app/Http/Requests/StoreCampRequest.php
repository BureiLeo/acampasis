<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StoreCampRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:120'],
            'location' => ['required', 'string', 'max:150'],
            'starts_on' => ['required', 'date_format:Y-m-d'],
            'ends_on' => ['required', 'date_format:Y-m-d', 'after_or_equal:starts_on'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha todos os campos.',
            'string' => 'Informe um texto válido.',
            'max' => 'Use até :max caracteres.',
            'date_format' => 'Confira a data informada.',
            'after_or_equal' => 'O término precisa ser no dia de início ou depois.',
        ];
    }
}
