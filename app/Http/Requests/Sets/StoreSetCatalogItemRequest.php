<?php

namespace App\Http\Requests\Sets;

use Illuminate\Foundation\Http\FormRequest;

class StoreSetCatalogItemRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'catalog_item_id' => ['required', 'integer', 'exists:catalog_items,id'],
            'set_item_id' => ['nullable', 'integer'],
        ];
    }

    public function setItemId(): ?int
    {
        $id = $this->validated('set_item_id');

        return $id === null ? null : (int) $id;
    }

    public function catalogItemId(): int
    {
        return (int) $this->validated('catalog_item_id');
    }
}
