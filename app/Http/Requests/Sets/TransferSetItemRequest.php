<?php

namespace App\Http\Requests\Sets;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class TransferSetItemRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'target_set_id' => [
                'required',
                'integer',
                Rule::exists('equipment_sets', 'id')->whereNull('deleted_at'),
            ],
        ];
    }

    public function targetSetId(): int
    {
        return (int) $this->validated('target_set_id');
    }
}
