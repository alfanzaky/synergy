<?php

namespace App\Http\Requests\Risk;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreRiskProfileRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'portfolio_id' => [
                'required',
                'integer',
                Rule::exists('portfolios', 'id')->where('user_id', $this->user()->id),
            ],
            'name'                    => ['nullable', 'string', 'max:100'],
            'risk_per_trade_percent'  => ['nullable', 'numeric', 'min:0.01', 'max:10'],
            'max_daily_loss_percent'  => ['nullable', 'numeric', 'min:0.01', 'max:50'],
            'max_weekly_loss_percent' => ['nullable', 'numeric', 'min:0.01', 'max:80'],
            'max_open_risk_percent'   => ['nullable', 'numeric', 'min:0.01', 'max:100'],
            'max_trades_per_day'      => ['nullable', 'integer', 'min:1', 'max:100'],
            'min_risk_reward_ratio'   => ['nullable', 'numeric', 'min:0', 'max:20'],
            'require_stop_loss'       => ['nullable', 'boolean'],
            'cooldown_after_losses'   => ['nullable', 'integer', 'min:0', 'max:20'],
            'is_active'               => ['nullable', 'boolean'],
        ];
    }
}
