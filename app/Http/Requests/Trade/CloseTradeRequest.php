<?php

namespace App\Http\Requests\Trade;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Validator;

class CloseTradeRequest extends FormRequest
{
    /**
     * Determine if the user is authorized to make this request.
     */
    public function authorize(): bool
    {
        $trade = $this->route('trade');

        return $trade && $trade->user_id === $this->user()->id && $trade->isOpen();
    }

    /**
     * Get the validation rules that apply to the request.
     *
     * @return array<string, ValidationRule|array<mixed>|string>
     */
    public function rules(): array
    {
        return [
            'exit_price' => ['required', 'numeric', 'min:0'],
            'closed_at' => ['nullable', 'date'],
            'commission' => ['nullable', 'numeric'],
            'swap' => ['nullable', 'numeric'],
            'use_fallback_estimate' => ['nullable', 'boolean'],
            'pnl_overridden' => ['nullable', 'boolean'],
            'profit_loss_override' => ['nullable', 'numeric'],
            'pnl_override_reason' => ['nullable', 'string', 'max:255'],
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
            'exit_price.required' => 'Exit price is required.',
            'exit_price.numeric' => 'Exit price must be a number.',
            'exit_price.min' => 'Exit price must be 0 or greater.',
            'closed_at.date' => 'Close date must be a valid date.',
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator) {
            if (! $this->filled('closed_at') || $validator->errors()->has('closed_at')) {
                return;
            }

            $trade = $this->route('trade');

            if (! $trade || ! $trade->opened_at) {
                return;
            }

            if ($this->date('closed_at')->lt($trade->opened_at)) {
                $validator->errors()->add('closed_at', 'Close date must be on or after the open date.');
            }
        });
    }
}
