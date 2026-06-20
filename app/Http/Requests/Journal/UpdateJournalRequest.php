<?php

namespace App\Http\Requests\Journal;

use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdateJournalRequest extends FormRequest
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
            'type' => ['sometimes', 'required', 'string', 'in:trade_review,daily_note,free_note'],
            'trade_id' => [
                'nullable',
                'integer',
                Rule::exists('trades', 'id')->where(
                    fn ($query) => $query->where('user_id', $this->user()->id)
                ),
            ],
            'entry_date' => ['sometimes', 'required', 'date'],
            'title' => ['sometimes', 'required', 'string', 'max:255'],
            'content' => ['sometimes', 'required', 'string', 'max:10000'],
            'screenshot' => ['nullable', 'image', 'max:5120'], // Max 5MB
            'setup_type' => ['nullable', 'string', 'max:50'],
            'session' => ['nullable', 'string', 'max:50'],
            'market_condition' => ['nullable', 'string', 'max:100'],
            'market_bias' => ['nullable', 'string', 'max:50'],
            'trading_plan' => ['nullable', 'string', 'max:5000'],
            'emotion' => ['nullable', 'string', 'max:50'],
            'mistake_tags' => ['nullable', 'array'],
            'mistake_tags.*' => ['string', 'max:50'],
            'discipline_score' => ['nullable', 'integer', 'min:1', 'max:10'],
            'followed_plan' => ['nullable', 'boolean'],
            'respected_risk' => ['nullable', 'boolean'],
            'overtraded' => ['nullable', 'boolean'],
            'revenge_traded' => ['nullable', 'boolean'],
            'net_pnl' => ['nullable', 'numeric'],
            'total_trades' => ['nullable', 'integer', 'min:0'],
            'lesson' => ['nullable', 'string', 'max:5000'],
            'tomorrow_focus' => ['nullable', 'string', 'max:5000'],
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
            'type.required' => 'Journal type is required.',
            'type.in' => 'Journal type must be trade_review, daily_note, or free_note.',
            'trade_id.exists' => 'Selected trade does not exist.',
            'entry_date.required' => 'Entry date is required.',
            'title.required' => 'Title is required.',
            'title.max' => 'Title cannot exceed 255 characters.',
            'content.required' => 'Content is required.',
            'content.max' => 'Content cannot exceed 10000 characters.',
            'screenshot.image' => 'Screenshot must be an image file.',
            'screenshot.max' => 'Screenshot cannot exceed 5MB.',
            'discipline_score.min' => 'Discipline score must be at least 1.',
            'discipline_score.max' => 'Discipline score cannot exceed 10.',
            'discipline_score.integer' => 'Discipline score must be an integer.',
            'total_trades.integer' => 'Total trades must be a positive integer.',
            'total_trades.min' => 'Total trades must be at least 0.',
        ];
    }

    /**
     * Prepare the data for validation.
     */
    protected function prepareForValidation(): void
    {
        if ($this->has('type') || ! $this->route('journal')) {
            $this->merge([
                'type' => $this->input('type', 'trade_review'),
            ]);
        }
    }
}
