<?php

namespace App\Http\Requests\Sets;

use App\Domain\Stats\CharacteristicInput;
use App\Domain\Stats\CharacteristicSource;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class SaveCharacteristicsRequest extends FormRequest
{
    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        return [
            'characteristics' => ['present', 'array', 'max:80'],
            'characteristics.*.stat' => ['required', 'string', 'max:60'],
            'characteristics.*.source' => ['required', Rule::enum(CharacteristicSource::class)],
            'characteristics.*.value' => ['required', 'integer', 'between:-9999,9999'],
        ];
    }

    /** @return list<CharacteristicInput> */
    public function toInputs(): array
    {
        /** @var list<array{stat: string, source: string, value: int|string}> $rows */
        $rows = array_values($this->validated('characteristics') ?? []);

        return array_map(
            fn (array $row) => new CharacteristicInput($row['stat'], CharacteristicSource::from($row['source']), (int) $row['value']),
            $rows,
        );
    }
}
