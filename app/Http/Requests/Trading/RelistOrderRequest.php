<?php

namespace App\Http\Requests\Trading;

use App\Domain\Shared\Kamas;
use App\Http\Requests\Concerns\ParsesKamas;
use Illuminate\Foundation\Http\FormRequest;

class RelistOrderRequest extends FormRequest
{
    use ParsesKamas;

    protected function prepareForValidation(): void
    {
        $this->parseKamasFields(['lot_price']);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return ['lot_price' => ['required', 'integer', 'min:0', 'max:'.Kamas::MAX]];
    }

    public function lotPrice(): int
    {
        return (int) $this->validated('lot_price');
    }
}
