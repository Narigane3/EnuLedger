<?php

namespace App\Http\Requests\Sets;

use Illuminate\Foundation\Http\FormRequest;

class StoreSetCatalogItemRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['catalog_item_id' => ['required', 'integer', 'exists:catalog_items,id']];
    }

    public function catalogItemId(): int
    {
        return (int) $this->validated('catalog_item_id');
    }
}
