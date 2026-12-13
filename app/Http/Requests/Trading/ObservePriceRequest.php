<?php

namespace App\Http\Requests\Trading;

use App\Domain\Shared\Kamas;
use App\Domain\Trading\ObservationData;
use App\Http\Requests\Concerns\ParsesKamas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ObservePriceRequest extends FormRequest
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
            'lot_size' => ['required', 'integer', Rule::in([1, 10, 100, 1000])],
            'lot_price' => ['required', 'integer', 'min:0', 'max:'.Kamas::MAX],
        ];
    }

    public function toData(): ObservationData
    {
        $v = $this->validated();

        return new ObservationData(
            serverId: (int) $v['server_id'],
            catalogItemId: isset($v['catalog_item_id']) ? (int) $v['catalog_item_id'] : null,
            itemName: $v['item_name'] ?? null,
            lotSize: (int) $v['lot_size'],
            lotPrice: (int) $v['lot_price'],
        );
    }
}
