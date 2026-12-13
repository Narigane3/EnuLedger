<?php

namespace App\Http\Requests\Production;

use App\Domain\Shared\Kamas;
use App\Http\Requests\Concerns\ParsesKamas;
use Illuminate\Foundation\Http\FormRequest;

class UpdateProductionPlanRequest extends FormRequest
{
    use ParsesKamas;

    protected function prepareForValidation(): void
    {
        $this->parseKamasFields(['tool_cost', 'travel_cost', 'expected_unit_price']);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $kamas = ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.Kamas::MAX];

        return [
            'quantity' => ['sometimes', 'integer', 'between:1,100000'],
            'server_id' => ['sometimes', 'integer', 'exists:servers,id'],
            'tool_cost' => $kamas,
            'travel_cost' => $kamas,
            'minutes' => ['sometimes', 'nullable', 'integer', 'between:0,1000000'],
            'expected_unit_price' => $kamas,
            'value_harvested' => ['sometimes', 'boolean'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        $values = $this->validated();

        // The three annex amounts are never null in the database: an emptied field means 0.
        foreach (['tool_cost', 'travel_cost', 'minutes'] as $field) {
            if (array_key_exists($field, $values) && $values[$field] === null) {
                $values[$field] = 0;
            }
        }

        return $values;
    }
}
