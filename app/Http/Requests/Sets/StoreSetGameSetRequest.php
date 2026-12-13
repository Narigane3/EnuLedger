<?php

namespace App\Http\Requests\Sets;

use Illuminate\Foundation\Http\FormRequest;

class StoreSetGameSetRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['game_set_id' => ['required', 'integer', 'exists:game_sets,id']];
    }

    public function gameSetId(): int
    {
        return (int) $this->validated('game_set_id');
    }
}
