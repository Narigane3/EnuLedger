<?php

namespace App\Http\Requests\Admin;

use App\Domain\Admin\ReferenceData;
use App\Domain\Admin\ReferenceType;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Shape validation only: slug uniqueness and "in use" rules live in the actions. */
class ReferenceRequest extends FormRequest
{
    public function type(): ReferenceType
    {
        return ReferenceType::from((string) $this->route('type'));
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $rules = [
            'name' => ['required', 'string', 'max:60'],
            'slug' => ['nullable', 'string', 'max:60', 'regex:/^[a-z0-9]+(?:-[a-z0-9]+)*$/'],
        ];

        if ($this->type() === ReferenceType::Slots) {
            $rules += [
                'group' => ['nullable', Rule::in(['equipment', 'companion', 'dofus'])],
                'max_per_set' => ['nullable', 'integer', 'between:1,10'],
                'sort_order' => ['nullable', 'integer', 'between:0,255'],
            ];
        }

        return $rules;
    }

    public function toData(): ReferenceData
    {
        /** @var array{name: string, slug?: string|null, group?: string|null, max_per_set?: int|string|null, sort_order?: int|string|null} $data */
        $data = $this->validated();

        return new ReferenceData(
            name: $data['name'],
            slug: $data['slug'] ?? null,
            group: $data['group'] ?? null,
            maxPerSet: isset($data['max_per_set']) ? (int) $data['max_per_set'] : null,
            sortOrder: isset($data['sort_order']) ? (int) $data['sort_order'] : null,
        );
    }
}
