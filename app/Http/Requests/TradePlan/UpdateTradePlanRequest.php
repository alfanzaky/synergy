<?php

namespace App\Http\Requests\TradePlan;

use App\Enums\TradePlanBias;
use App\Enums\TradePlanStatus;
use App\Models\TradePlan;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateTradePlanRequest extends FormRequest
{
    public function authorize(): bool
    {
        /** @var TradePlan $tradePlan */
        $tradePlan = $this->route('tradePlan');

        return $this->user()->can('update', $tradePlan);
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

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // ── Core ────────────────────────────────────────────────────────
            'symbol' => ['sometimes', 'string', 'max:20'],

            // ── Bias & Analysis ─────────────────────────────────────────────
            'market_bias'    => ['sometimes', 'nullable', Rule::enum(TradePlanBias::class)],
            'bias'           => ['sometimes', 'nullable', Rule::enum(TradePlanBias::class)],
            'bias_reasons'   => ['sometimes', 'nullable', 'array'],
            'bias_reasons.*' => ['string', 'max:50'],

            // ── Timeframe Analysis ──────────────────────────────────────────
            'timeframe'  => ['sometimes', 'nullable', 'string', 'max:10'],
            'setup_type' => ['sometimes', 'nullable', 'string', 'max:100'],
            'htf_type'   => ['sometimes', 'nullable', 'string', 'max:30'],
            'htf_note'   => ['sometimes', 'nullable', 'string', 'max:2000'],
            'ltf_type'   => ['sometimes', 'nullable', 'string', 'max:30'],
            'ltf_note'   => ['sometimes', 'nullable', 'string', 'max:2000'],

            // ── Price Levels ────────────────────────────────────────────────
            'entry_price' => ['sometimes', 'nullable', 'numeric', 'min:0.00001'],
            'stop_loss'   => ['sometimes', 'nullable', 'numeric', 'min:0.00001'],
            'take_profit' => ['sometimes', 'nullable', 'numeric', 'min:0.00001'],

            // ── Key Levels ──────────────────────────────────────────────────
            'support_level'    => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'resistance_level' => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'supply_zone'      => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'demand_zone'      => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'liquidity_zone'   => ['sometimes', 'nullable', 'numeric', 'min:0'],
            'key_levels_note'  => ['sometimes', 'nullable', 'string', 'max:2000'],

            // ── Entry Trigger ───────────────────────────────────────────────
            'entry_trigger'               => ['sometimes', 'nullable', 'string', 'max:100'],
            'entry_trigger_json'          => ['sometimes', 'nullable', 'array'],
            'entry_trigger_json.selected' => ['sometimes', 'nullable', 'array'],
            'entry_trigger_json.custom'   => ['sometimes', 'nullable', 'string', 'max:1000'],

            // ── Thesis & Invalidation ───────────────────────────────────────
            'notes'             => ['sometimes', 'nullable', 'string', 'max:5000'],
            'invalidation_rule' => ['sometimes', 'nullable', 'string', 'max:5000'],

            // ── Risk ────────────────────────────────────────────────────────
            'risk_percent' => ['sometimes', 'nullable', 'numeric', 'min:0.01', 'max:100'],

            // ── Psychology ──────────────────────────────────────────────────
            'confidence'     => ['sometimes', 'nullable', 'integer', 'min:0', 'max:100'],
            'emotion_reason' => ['sometimes', 'nullable', 'string', Rule::in([
                'setup_valid', 'fomo', 'revenge', 'bored', 'recover_loss',
            ])],

            // ── Status ──────────────────────────────────────────────────────
            'status' => ['sometimes', 'nullable', Rule::enum(TradePlanStatus::class)],

            // ── Watch deadline ───────────────────────────────────────────────
            'watch_until' => ['sometimes', 'nullable', 'date'],
        ];
    }
}
