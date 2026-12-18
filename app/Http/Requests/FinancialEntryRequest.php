<?php

namespace App\Http\Requests;

use App\Models\FinancialEntry;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class FinancialEntryRequest extends FormRequest
{
    protected $errorBag = 'entry';

    public const AMOUNT_PATTERN = 'regex:/^(?:[0-9]{1,9}|[0-9]{1,3}(?:\.[0-9]{3}){1,2})(?:,[0-9]{1,2})?$/D';

    protected function prepareForValidation(): void
    {
        if ($this->routeIs('finance.donate')) {
            $this->errorBag = 'donation';
            $this->merge(['type' => 'entrada', 'category' => 'Doações', 'description' => $this->input('description') ?? 'Doação']);
        }
    }

    public function rules(): array
    {
        return [
            'type' => ['required', 'in:entrada,saida'],
            'paid_on' => ['required', 'date_format:Y-m-d', 'before_or_equal:today'],
            'category' => ['required', 'string', 'max:80'],
            'description' => ['required', 'string', 'max:180'],
            'method' => ['required', Rule::in(FinancialEntry::METHODS)],
            'amount' => ['bail', 'required', 'string', self::AMOUNT_PATTERN, 'regex:/[1-9]/'],
            'account' => ['required', Rule::in(array_keys(FinancialEntry::ACCOUNTS))],
            'campaign_id' => ['bail', 'nullable', 'integer', Rule::exists('campaigns', 'id')->where('camp_id', $this->route('camp')->id)],
            'donor' => [$this->routeIs('finance.donate') ? 'nullable' : 'exclude', 'string', 'max:120'],
        ];
    }

    public function messages(): array
    {
        return ['required' => 'Preencha todos os campos.', 'amount.regex' => 'Use um valor maior que zero, como 1.250,50.', 'paid_on.date_format' => 'Informe uma data válida.', 'paid_on.before_or_equal' => 'Informe a data em que o dinheiro entrou ou saiu, até hoje.', 'max' => 'Use até :max caracteres.', 'in' => 'Confira o tipo e a forma de pagamento.'];
    }

    public static function cents(string $value): int
    {
        $parts = explode(',', str_replace('.', '', $value));

        return (int) $parts[0] * 100 + (int) str_pad($parts[1] ?? '', 2, '0');
    }
}
