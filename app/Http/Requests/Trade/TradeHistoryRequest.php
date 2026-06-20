<?php

namespace App\Http\Requests\Trade;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TradeHistoryRequest extends FormRequest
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
     */
    public function rules(): array
    {
        return [
            'symbol' => 'nullable|string|max:20',
            'type' => ['nullable', 'string', Rule::in(['buy', 'sell'])],
            'start_date' => 'nullable|date',
            'end_date' => 'nullable|date|after_or_equal:start_date',
        ];
    }

    /**
     * Get validated filters.
     */
    public function getFilters(): array
    {
        return array_filter([
            'symbol' => $this->validated('symbol'),
            'type' => $this->validated('type'),
            'start_date' => $this->validated('start_date'),
            'end_date' => $this->validated('end_date'),
        ]);
    }
}
