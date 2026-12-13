<?php

namespace App\Http\Requests\Production;

use App\Domain\Production\PriceSource;
use App\Domain\Production\SupplyMode;
use App\Domain\Shared\Kamas;
use App\Http\Requests\Concerns\ParsesKamas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class UpdatePlanLineRequest extends FormRequest
{
    use ParsesKamas;

    protected function prepareForValidation(): void
    {
        $this->parseKamasFields(['manual_unit_price']);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'price_source' => ['sometimes', Rule::enum(PriceSource::class)],
            'supply_mode' => ['sometimes', Rule::enum(SupplyMode::class)],
            'harvested_share' => ['sometimes', 'integer', 'between:0,100'],
            'manual_unit_price' => ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.Kamas::MAX],
            'craft_intermediate' => ['sometimes', 'boolean'],
        ];
    }

    /** @return array<string, mixed> */
    public function changes(): array
    {
        return $this->validated();
    }
}
