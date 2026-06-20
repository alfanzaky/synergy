<?php

namespace App\Http\Requests\Portfolio;

use App\Services\MetaTrader\BrokerTimeResolver;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StorePortfolioRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        return true;
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'size:3', 'in:USD,EUR,GBP,IDR'],
            'initial_balance' => ['required', 'numeric', 'min:0'],
            'broker_timezone' => ['nullable', 'integer', 'min:-12', 'max:14'],
            'broker_timezone_mode' => ['nullable', 'string', Rule::in([
                BrokerTimeResolver::MODE_FIXED_OFFSET,
                BrokerTimeResolver::MODE_NEW_YORK_CLOSE,
            ])],
            'broker_timezone_offset' => ['nullable', 'integer', 'min:-12', 'max:14'],
            'display_timezone' => ['nullable', 'timezone'],
        ];
    }
}
