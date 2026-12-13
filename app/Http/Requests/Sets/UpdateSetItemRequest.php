<?php

namespace App\Http\Requests\Sets;

use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\SetItemChanges;
use App\Domain\Shared\Kamas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Inline edition sends one or a few fields: every rule is "sometimes".
 */
class UpdateSetItemRequest extends FormRequest
{
    private const PRICES = ['estimated_price', 'purchase_price', 'sale_price'];

    protected function prepareForValidation(): void
    {
        $parsed = [];

        foreach (self::PRICES as $field) {
            if ($this->exists($field)) {
                $raw = $this->input($field);
                $parsed[$field] = is_string($raw) && trim($raw) === '' ? null : (Kamas::parse($raw) ?? $raw);
            }
        }

        $this->merge($parsed);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $price = ['sometimes', 'nullable', 'integer', 'min:0', 'max:'.Kamas::MAX];

        return [
            'name' => ['sometimes', 'nullable', 'string', 'max:120'],
            'status' => ['sometimes', Rule::enum(ItemStatus::class)],
            'estimated_price' => $price,
            'purchase_price' => $price,
            'sale_price' => $price,
            'priority' => ['sometimes', 'nullable', 'integer', 'between:1,3'],
            'notes' => ['sometimes', 'nullable', 'string', 'max:2000'],
        ];
    }

    public function toChanges(): SetItemChanges
    {
        $values = $this->validated();

        if (isset($values['status'])) {
            $values['status'] = ItemStatus::from($values['status']);
        }

        return new SetItemChanges($values);
    }
}
