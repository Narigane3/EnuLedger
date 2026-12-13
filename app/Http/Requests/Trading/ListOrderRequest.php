<?php

namespace App\Http\Requests\Trading;

use App\Domain\Shared\Kamas;
use App\Domain\Trading\ItemKey;
use App\Domain\Trading\ListOrderData;
use App\Http\Requests\Concerns\ParsesKamas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ListOrderRequest extends FormRequest
{
    use ParsesKamas;

    protected function prepareForValidation(): void
    {
        $this->parseKamasFields(['lot_price']);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'server_id' => ['required', 'integer', 'exists:servers,id'],
            'item_key' => ['required', 'string', 'max:140', fn ($attribute, $value, $fail) => ItemKey::isValid((string) $value) ?: $fail(__('This item is unknown.'))],
            'lots' => ['required', 'integer', 'between:1,100000'],
            'lot_size' => ['required', 'integer', Rule::in([1, 10, 100, 1000])],
            'lot_price' => ['required', 'integer', 'min:0', 'max:'.Kamas::MAX],
            'character_id' => ['nullable', 'integer', Rule::exists('characters', 'id')->where('user_id', $this->user()?->id)->whereNull('deleted_at')],
        ];
    }

    public function toData(): ListOrderData
    {
        $v = $this->validated();

        return new ListOrderData(
            serverId: (int) $v['server_id'],
            itemKey: $v['item_key'],
            lots: (int) $v['lots'],
            lotSize: (int) $v['lot_size'],
            lotPrice: (int) $v['lot_price'],
            characterId: isset($v['character_id']) ? (int) $v['character_id'] : null,
        );
    }
}
