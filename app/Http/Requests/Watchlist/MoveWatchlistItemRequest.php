<?php

namespace App\Http\Requests\Watchlist;

use App\Models\Watchlist;
use Illuminate\Contracts\Validation\ValidationRule;
use Illuminate\Foundation\Http\FormRequest;

class MoveWatchlistItemRequest extends FormRequest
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
            'target_watchlist_id' => [
                'required',
                'exists:watchlists,id',
                function ($attribute, $value, $fail) {
                    $isOwned = Watchlist::where('id', $value)
                        ->where('user_id', $this->user()->id)
                        ->exists();

                    if (! $isOwned) {
                        $fail('Target watchlist tidak ditemukan.');
                    }
                },
            ],
        ];
    }
}
