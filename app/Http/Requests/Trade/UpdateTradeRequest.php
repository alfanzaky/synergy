<?php

namespace App\Http\Requests\Trade;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class UpdateTradeRequest extends FormRequest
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
            'symbol' => ['sometimes', 'required', 'string', 'max:20'],
            'volume' => ['sometimes', 'required', 'numeric', 'min:0.00000001'],
            'entry_price' => ['sometimes', 'required', 'numeric', 'min:0'],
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
            'symbol.required' => 'Symbol is required.',
            'symbol.max' => 'Symbol cannot exceed 20 characters.',
            'volume.numeric' => 'Volume must be a number.',
            'volume.min' => 'Volume must be greater than 0.',
            'entry_price.numeric' => 'Entry price must be a number.',
            'entry_price.min' => 'Entry price must be 0 or greater.',
            'notes.max' => 'Notes cannot exceed 5000 characters.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('symbol')) {
            $this->merge([
                'symbol' => strtoupper($this->symbol),
            ]);
        }
    }
}
