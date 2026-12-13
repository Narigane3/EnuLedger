<?php

namespace App\Http\Requests\Characters;

use App\Domain\Characters\CharacterData;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Shape validation only. Business rules (name uniqueness) live in the actions.
 */
class CharacterRequest extends FormRequest
{
    /**
     * @return array<string, array<int, string>>
     */
    public function rules(): array
    {
        return [
            'name' => ['required', 'string', 'max:50'],
            'breed_class_id' => ['required', 'integer', 'exists:breed_classes,id'],
            'server_id' => ['required', 'integer', 'exists:servers,id'],
            'notes' => ['nullable', 'string', 'max:2000'],
        ];
    }

    public function toData(): CharacterData
    {
        /** @var array{name: string, breed_class_id: int, server_id: int, notes?: string|null} $data */
        $data = $this->validated();

        return new CharacterData(
            name: $data['name'],
            breedClassId: (int) $data['breed_class_id'],
            serverId: (int) $data['server_id'],
            notes: $data['notes'] ?? null,
        );
    }
}
