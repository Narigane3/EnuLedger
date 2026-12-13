<?php

namespace App\Http\Requests\Trading;

use App\Domain\Shared\Kamas;
use App\Domain\Trading\PurchaseData;
use App\Http\Requests\Concerns\ParsesKamas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class PurchaseRequest extends FormRequest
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
            'catalog_item_id' => ['nullable', 'integer', 'exists:catalog_items,id'],
            'item_name' => ['required_without:catalog_item_id', 'nullable', 'string', 'max:120'],
            'lots' => ['required', 'integer', 'between:1,100000'],
            'lot_size' => ['required', 'integer', Rule::in([1, 10, 100, 1000])],
            'lot_price' => ['required', 'integer', 'min:0', 'max:'.Kamas::MAX],
            'character_id' => ['nullable', 'integer', Rule::exists('characters', 'id')->where('user_id', $this->user()?->id)->whereNull('deleted_at')],
            'source' => ['nullable', Rule::in(['hdv', 'craft', 'harvest', 'other'])],
        ];
    }

    public function toData(): PurchaseData
    {
        $v = $this->validated();

        return new PurchaseData(
            serverId: (int) $v['server_id'],
            catalogItemId: isset($v['catalog_item_id']) ? (int) $v['catalog_item_id'] : null,
            itemName: $v['item_name'] ?? null,
            lots: (int) $v['lots'],
            lotSize: (int) $v['lot_size'],
            lotPrice: (int) $v['lot_price'],
            characterId: isset($v['character_id']) ? (int) $v['character_id'] : null,
            source: $v['source'] ?? 'hdv',
        );
    }
}
