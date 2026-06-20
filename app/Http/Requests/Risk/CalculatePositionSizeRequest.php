<?php

namespace App\Http\Requests\Risk;

use App\Enums\RiskDirection;
use App\Enums\RiskMode;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CalculatePositionSizeRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Normalize symbol to uppercase before validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('symbol')) {
            $this->merge(['symbol' => strtoupper($this->symbol)]);
        }
    }

    public function rules(): array
    {
        return [
            'portfolio_id' => [
                'required',
                'integer',
                Rule::exists('portfolios', 'id')->where('user_id', $this->user()->id),
            ],
            'broker_symbol' => ['nullable', 'string', 'max:50'],
            'symbol'      => ['required', 'string', 'max:50'],
            'direction'   => ['required', Rule::enum(RiskDirection::class)],
            'entry_price' => ['required', 'numeric', 'min:0.00001'],
            'stop_loss'   => ['nullable', 'numeric', 'min:0.00001'],
            'take_profit' => ['nullable', 'numeric', 'min:0.00001'],
            'risk_mode'   => ['required', Rule::enum(RiskMode::class)],
            'risk_value'  => ['required', 'numeric', 'min:0.01', 'max:100000'],
            'persist'     => ['nullable', 'boolean'],
        ];
    }
}
