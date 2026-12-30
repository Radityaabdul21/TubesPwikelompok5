<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CranialRoomActionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'action_id' => ['required', 'string', 'max:80', 'regex:/^[A-Za-z0-9_-]+$/'],
            'expected_version' => ['required', 'integer', 'min:0'],
            'round_id' => ['nullable', 'string', 'max:80'],
            'type' => ['required', Rule::in(['ready', 'start', 'uno_play', 'uno_draw', 'uno_pass', 'scan', 'answer', 'pass', 'next_round', 'rematch', 'leave'])],
            'total_cards' => ['nullable', 'integer', Rule::in([0, 6, 12])],
            'question_limit' => ['nullable', 'integer', 'between:0,100'],
            'question_instance_id' => ['nullable', 'string', 'max:160'],
            'card_id' => ['nullable', 'string', 'max:160'],
            'chosen_color' => ['nullable', Rule::in(['red', 'yellow', 'blue', 'green'])],
            'marker_id' => ['nullable', 'string', 'max:128'],
            'option_id' => ['nullable', Rule::in(['A', 'B', 'C', 'D'])],
        ];
    }
}
