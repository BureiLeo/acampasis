<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class BudgetItemRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $this->errorBag = 'budget'.($this->route('budgetItem')?->id ?? '');
    }

    public function rules(): array
    {
        return [
            'description' => ['required', 'string', 'max:180'],
            'category' => ['required', 'string', 'max:80'],
            'quantity' => ['required', 'integer', 'between:1,99999'],
            'unit_price' => ['required', 'string', FinancialEntryRequest::AMOUNT_PATTERN, 'regex:/[1-9]/'],
        ];
    }

    public function messages(): array
    {
        return [
            'required' => 'Preencha todos os campos.',
            'max' => 'Use até :max caracteres.',
            'quantity.integer' => 'Use uma quantidade inteira.',
            'quantity.between' => 'A quantidade deve estar entre 1 e 99.999.',
            'unit_price.regex' => 'Informe um preço positivo, como 1.250,50.',
        ];
    }
}
