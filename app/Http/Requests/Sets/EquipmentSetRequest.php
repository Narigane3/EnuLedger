<?php

namespace App\Http\Requests\Sets;

use App\Domain\Sets\EquipmentSetData;
use Illuminate\Foundation\Http\FormRequest;

class EquipmentSetRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:80'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function toData(): EquipmentSetData
    {
        /** @var array{name: string, notes?: string|null} $data */
        $data = $this->validated();

        return new EquipmentSetData($data['name'], $data['notes'] ?? null);
    }
}
