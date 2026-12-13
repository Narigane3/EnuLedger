<?php

namespace App\Http\Requests\Sets;

use Illuminate\Foundation\Http\FormRequest;

class StoreSetItemRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['slot_id' => ['required', 'integer', 'exists:slots,id']];
    }

    public function slotId(): int
    {
        return (int) $this->validated('slot_id');
    }
}
