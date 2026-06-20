<?php

namespace App\Http\Requests\Dashboard;

use App\Enums\DateRange;
use Illuminate\Foundation\Http\FormRequest;

class DashboardIndexRequest extends FormRequest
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
            'range' => 'sometimes|in:'.implode(',', DateRange::values()),
            'portfolio_id' => 'sometimes|exists:portfolios,id,user_id,'.$this->user()->id,
            'calendar_date_basis' => 'sometimes|in:opened_at,closed_at',
        ];
    }

    /**
     * Get custom messages for validator errors.
     */
    public function messages(): array
    {
        return [
            'range.in' => 'The selected range is invalid. Valid values are: '.implode(', ', DateRange::values()),
            'calendar_date_basis.in' => 'The calendar date basis must be either opened_at or closed_at.',
        ];
    }

    /**
     * Get validated range with default value.
     */
    public function getRange(): string
    {
        return $this->validated('range', DateRange::SEVEN_DAYS->value);
    }

    /**
     * Get the calendar date basis: 'opened_at' (entry date) or 'closed_at' (realized PnL date).
     * Defaults to 'opened_at' so the calendar shows the trade entry date by default.
     */
    public function getCalendarDateBasis(): string
    {
        return $this->validated('calendar_date_basis') ?? 'opened_at';
    }
}

