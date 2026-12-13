<?php

namespace App\Http\Requests\Settings;

use Illuminate\Foundation\Http\FormRequest;

class EconomySettingsRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('hdv_tax_rate'))) {
            $this->merge(['hdv_tax_rate' => str_replace(',', '.', trim($this->input('hdv_tax_rate')))]);
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'hdv_tax_rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
        ];
    }

    public function taxRate(): float
    {
        return (float) $this->validated('hdv_tax_rate');
    }
}
