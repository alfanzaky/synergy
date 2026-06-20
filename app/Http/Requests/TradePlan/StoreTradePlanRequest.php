<?php

namespace App\Http\Requests\TradePlan;

use App\Enums\TradePlanBias;
use App\Enums\TradePlanStatus;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTradePlanRequest extends FormRequest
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

    /**
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            // ── Core ────────────────────────────────────────────────────────
            'portfolio_id' => [
                'required',
                'integer',
                Rule::exists('portfolios', 'id')->where('user_id', $this->user()->id),
            ],
            'symbol' => ['required', 'string', 'max:20'],

            // ── Bias & Analysis ─────────────────────────────────────────────
            'market_bias'  => ['nullable', Rule::enum(TradePlanBias::class)],
            'bias'         => ['nullable', Rule::enum(TradePlanBias::class)],
            'bias_reasons' => ['nullable', 'array'],
            'bias_reasons.*' => ['string', 'max:50'],

            // ── Timeframe Analysis ──────────────────────────────────────────
            'timeframe'  => ['nullable', 'string', 'max:10'],
            'setup_type' => ['nullable', 'string', 'max:100'],
            'htf_type'   => ['nullable', 'string', 'max:30'],
            'htf_note'   => ['nullable', 'string', 'max:2000'],
            'ltf_type'   => ['nullable', 'string', 'max:30'],
            'ltf_note'   => ['nullable', 'string', 'max:2000'],

            // ── Price Levels (optional — set at execution time) ─────────────
            'entry_price' => ['nullable', 'numeric', 'min:0.00001'],
            'stop_loss'   => ['nullable', 'numeric', 'min:0.00001'],
            'take_profit' => ['nullable', 'numeric', 'min:0.00001'],

            // ── Key Levels ──────────────────────────────────────────────────
            'support_level'    => ['nullable', 'numeric', 'min:0'],
            'resistance_level' => ['nullable', 'numeric', 'min:0'],
            'supply_zone'      => ['nullable', 'numeric', 'min:0'],
            'demand_zone'      => ['nullable', 'numeric', 'min:0'],
            'liquidity_zone'   => ['nullable', 'numeric', 'min:0'],
            'key_levels_note'  => ['nullable', 'string', 'max:2000'],

            // ── Entry Trigger ───────────────────────────────────────────────
            'entry_trigger'          => ['nullable', 'string', 'max:100'],
            'entry_trigger_json'     => ['nullable', 'array'],
            'entry_trigger_json.selected' => ['nullable', 'array'],
            'entry_trigger_json.custom'   => ['nullable', 'string', 'max:1000'],

            // ── Thesis & Invalidation ───────────────────────────────────────
            'notes'             => ['nullable', 'string', 'max:5000'],
            'invalidation_rule' => ['nullable', 'string', 'max:5000'],

            // ── Risk ────────────────────────────────────────────────────────
            'risk_percent' => ['nullable', 'numeric', 'min:0.01', 'max:100'],

            // ── Psychology ──────────────────────────────────────────────────
            'confidence'     => ['nullable', 'integer', 'min:0', 'max:100'],
            'emotion_reason' => ['nullable', 'string', Rule::in([
                'setup_valid', 'fomo', 'revenge', 'bored', 'recover_loss',
            ])],

            // ── Status ──────────────────────────────────────────────────────
            'status' => ['nullable', Rule::enum(TradePlanStatus::class)],

            // ── Watch deadline ───────────────────────────────────────────────
            'watch_until' => ['nullable', 'date'],
        ];
    }

    public function messages(): array
    {
        return [
            'bias_reasons.*.string' => 'Each bias reason must be a text value.',
        ];
    }

    /**
     * Direction-aware cross-field validation.
     *
     * Bullish (long):  SL must be below entry, TP must be above entry.
     * Bearish (short): SL must be above entry, TP must be below entry.
     * Neutral:         No hard direction check.
     */
    public function withValidator(\Illuminate\Validation\Validator $validator): void
    {
        $validator->after(function (\Illuminate\Validation\Validator $v) {
            $bias   = $this->market_bias ?? $this->bias;
            $entry  = (float) $this->entry_price;
            $sl     = (float) $this->stop_loss;
            $tp     = (float) $this->take_profit;

            if (! $bias || ! $entry || ! $sl || ! $tp) {
                return;
            }

            if ($bias === TradePlanBias::BULLISH->value) {
                if ($sl >= $entry) {
                    $v->errors()->add('stop_loss', 'For a bullish plan, stop loss must be below the entry price.');
                }
                if ($tp <= $entry) {
                    $v->errors()->add('take_profit', 'For a bullish plan, take profit must be above the entry price.');
                }
            }

            if ($bias === TradePlanBias::BEARISH->value) {
                if ($sl <= $entry) {
                    $v->errors()->add('stop_loss', 'For a bearish plan, stop loss must be above the entry price.');
                }
                if ($tp >= $entry) {
                    $v->errors()->add('take_profit', 'For a bearish plan, take profit must be below the entry price.');
                }
            }
        });
    }
}
