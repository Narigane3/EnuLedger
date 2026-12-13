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

        // The profitability fields are optional (the settings form sends them all, older callers only the tax rate).
        foreach (['profit_green_percent', 'profit_amber_percent', 'price_stale_days'] as $field) {
            if ($this->input($field) === '') {
                $this->request->remove($field);
            }
        }
    }

    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'hdv_tax_rate' => ['required', 'numeric', 'between:0,100', 'decimal:0,2'],
            'profit_green_percent' => ['sometimes', 'integer', 'between:0,1000'],
            'profit_amber_percent' => ['sometimes', 'integer', 'between:-100,1000'],
            'price_stale_days' => ['sometimes', 'integer', 'between:1,365'],
        ];
    }

    public function taxRate(): float
    {
        return (float) $this->validated('hdv_tax_rate');
    }

    public function greenPercent(): ?int
    {
        return $this->has('profit_green_percent') ? (int) $this->validated('profit_green_percent') : null;
    }

    public function amberPercent(): ?int
    {
        return $this->has('profit_amber_percent') ? (int) $this->validated('profit_amber_percent') : null;
    }

    public function staleDays(): ?int
    {
        return $this->has('price_stale_days') ? (int) $this->validated('price_stale_days') : null;
    }
}
