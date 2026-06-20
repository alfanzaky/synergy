<?php

namespace App\Http\Requests\Portfolio;

use App\Services\MetaTrader\BrokerTimeResolver;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePortfolioRequest extends FormRequest
{
    public function authorize(): bool
    {
        $portfolio = $this->route('portfolio');

        return $portfolio && $portfolio->user_id === $this->user()->id;
    }

    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:255'],
            'currency' => ['required', 'string', 'max:10'],
            'connection_type' => ['nullable', 'string', Rule::in(['manual', 'broker', 'webhook'])],
            'broker_platform' => ['nullable', 'string', Rule::in(['mt4', 'mt5', 'other'])],
            'broker_name' => ['nullable', 'string', 'max:255'],
            'broker_server' => ['nullable', 'string', 'max:255'],
            'meta_api_account_id' => ['nullable', 'string', 'max:255'],
            'broker_timezone' => ['nullable', 'integer', 'between:-12,14'],
            'broker_timezone_mode' => ['nullable', 'string', Rule::in([
                BrokerTimeResolver::MODE_FIXED_OFFSET,
                BrokerTimeResolver::MODE_NEW_YORK_CLOSE,
            ])],
            'broker_timezone_offset' => ['nullable', 'integer', 'between:-12,14'],
            'display_timezone' => ['nullable', 'timezone'],
        ];
    }
}
