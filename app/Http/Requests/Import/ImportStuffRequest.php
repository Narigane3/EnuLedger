<?php

namespace App\Http\Requests\Import;

use App\Domain\Import\ImportLineData;
use App\Domain\Import\ImportStuffData;
use App\Domain\Import\SlotLabelMatcher;
use App\Domain\Sets\ItemStatus;
use App\Domain\Shared\Kamas;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ImportStuffRequest extends FormRequest
{
    protected function prepareForValidation(): void
    {
        $lines = $this->input('lines');

        if (! is_array($lines)) {
            return;
        }

        foreach ($lines as $index => $line) {
            if (! is_array($line)) {
                continue;
            }

            foreach (['purchase_price', 'sale_price'] as $field) {
                if (array_key_exists($field, $line)) {
                    $raw = $line[$field];
                    $lines[$index][$field] = is_string($raw) && trim($raw) === '' ? null : (Kamas::parse($raw) ?? $raw);
                }
            }
        }

        $this->merge(['lines' => $lines]);
    }

    /** @return array<string, array<int, mixed>> */
    public function rules(): array
    {
        $price = ['nullable', 'integer', 'min:0', 'max:'.Kamas::MAX];

        return [
            'set_name' => ['required', 'string', 'max:80'],
            'lines' => ['required', 'array', 'min:1', 'max:60'],
            'lines.*.slot_slug' => ['required', 'string', Rule::in(array_keys(SlotLabelMatcher::CAPACITY))],
            'lines.*.position' => ['required', 'integer', 'between:1,6'],
            'lines.*.name' => ['nullable', 'string', 'max:120'],
            'lines.*.purchase_price' => $price,
            'lines.*.sale_price' => $price,
            'lines.*.status' => ['required', Rule::enum(ItemStatus::class)],
            'lines.*.catalog_item_id' => ['nullable', 'integer', 'exists:catalog_items,id'],
            'lines.*.source_label' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function toData(): ImportStuffData
    {
        /** @var array{set_name: string, lines: array<int, array<string, mixed>>} $data */
        $data = $this->validated();

        return new ImportStuffData(
            $data['set_name'],
            array_map(fn (array $line) => new ImportLineData(
                (string) $line['slot_slug'],
                (int) $line['position'],
                isset($line['name']) ? (string) $line['name'] : null,
                isset($line['purchase_price']) ? (int) $line['purchase_price'] : null,
                isset($line['sale_price']) ? (int) $line['sale_price'] : null,
                ItemStatus::from((string) $line['status']),
                isset($line['catalog_item_id']) ? (int) $line['catalog_item_id'] : null,
                isset($line['source_label']) ? (string) $line['source_label'] : null,
            ), array_values($data['lines'])),
        );
    }
}
