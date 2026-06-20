<?php

namespace App\Http\Requests\Trade;

use App\Models\Portfolio;
use App\Services\ManualTradeTimeService;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class StoreTradeRequest extends FormRequest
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
            'portfolio_id' => [
                'required',
                'integer',
                Rule::exists('portfolios', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()->id)
                ),
            ],
            'symbol' => ['required', 'string', 'regex:/^[A-Za-z0-9._-]+$/', 'max:20'],
            'type' => ['required', 'string', 'in:buy,sell'],
            'volume' => ['required', 'numeric', 'min:0.00000001'],
            'entry_price' => ['required', 'numeric', 'min:0'],
            'opened_at' => ['nullable', 'date'],
            'status' => ['required', 'string', 'in:open,closed'],
            'exit_price' => ['required_if:status,closed', 'nullable', 'numeric', 'min:0'],
            'closed_at' => ['nullable', 'date', 'after_or_equal:opened_at'],
            'commission' => ['nullable', 'numeric'],
            'swap' => ['nullable', 'numeric'],
            'use_fallback_estimate' => ['nullable', 'boolean'],
            'pnl_overridden' => ['nullable', 'boolean'],
            'profit_loss_override' => ['nullable', 'numeric'],
            'pnl_override_reason' => ['nullable', 'string', 'max:255'],
            'notes' => ['nullable', 'string', 'max:5000'],
        ];
    }

    /**
     * Get custom messages for validator errors.
     *
     * @return array<string, string>
     */
    public function messages(): array
    {
        return [
            'portfolio_id.required' => 'Portfolio is required.',
            'portfolio_id.exists' => 'Selected portfolio does not exist.',
            'symbol.required' => 'Symbol is required.',
            'symbol.max' => 'Symbol cannot exceed 20 characters.',
            'symbol.regex' => 'Symbol must only contain letters, numbers, dots, underscores, and hyphens (e.g., XAUUSD.m).',
            'type.required' => 'Trade type is required.',
            'type.in' => 'Trade type must be either buy or sell.',
            'volume.required' => 'Volume is required.',
            'volume.numeric' => 'Volume must be a number.',
            'volume.min' => 'Volume must be greater than 0.',
            'entry_price.required' => 'Entry price is required.',
            'entry_price.numeric' => 'Entry price must be a number.',
            'entry_price.min' => 'Entry price must be 0 or greater.',
            'status.required' => 'Trade status is required.',
            'status.in' => 'Trade status must be either open or closed.',
            'exit_price.required_if' => 'Exit price is required when logging a closed trade.',
            'exit_price.numeric' => 'Exit price must be a number.',
            'exit_price.min' => 'Exit price must be 0 or greater.',
            'closed_at.date' => 'Closed time must be a valid date.',
            'closed_at.after_or_equal' => 'Closed time must be on or after the opened time.',
            'notes.max' => 'Notes cannot exceed 5000 characters.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        $payload = [
            'symbol' => strtoupper($this->symbol),
            'user_id' => $this->user()->id,
            'status' => $this->input('status', 'closed'),
        ];

        $portfolio = $this->manualTimePortfolio();

        if ($portfolio) {
            $normalizer = app(ManualTradeTimeService::class);

            if ($this->filled('opened_at')) {
                $payload['opened_at'] = $normalizer->normalize($portfolio, $this->input('opened_at'));
            }

            if ($this->filled('closed_at')) {
                $payload['closed_at'] = $normalizer->normalize($portfolio, $this->input('closed_at'));
            }
        }

        $this->merge($payload);
    }

    private function manualTimePortfolio(): ?Portfolio
    {
        if (! $this->filled('portfolio_id') || ! $this->user()) {
            return null;
        }

        return Portfolio::query()
            ->whereKey($this->input('portfolio_id'))
            ->where('user_id', $this->user()->id)
            ->first();
    }
}
