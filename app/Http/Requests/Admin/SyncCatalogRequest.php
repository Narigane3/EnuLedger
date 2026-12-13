<?php

namespace App\Http\Requests\Admin;

use Illuminate\Foundation\Http\FormRequest;

class SyncCatalogRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return ['force' => ['sometimes', 'boolean']];
    }

    public function force(): bool
    {
        return $this->boolean('force');
    }
}
