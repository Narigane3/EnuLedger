<?php

namespace App\Http\Requests\Catalog;

use App\Domain\Catalog\CatalogSearchCriteria;
use Illuminate\Foundation\Http\FormRequest;

/**
 * Query string of the catalogue page. Deliberately lenient: a bad value is ignored instead of
 * rejecting the whole search, since filters come from a form the user edits freely.
 */
class CatalogSearchRequest extends FormRequest
{
    /** @return array<string, array<int, string>> */
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'slot' => ['nullable', 'string', 'max:40'],
            'sort' => ['nullable', 'string', 'max:20'],
            'stats' => ['nullable', 'array', 'max:6'],
        ];
    }

    public function criteria(): CatalogSearchCriteria
    {
        $stats = [];
        foreach ((array) $this->query('stats', []) as $row) {
            if (! is_array($row)) {
                continue;
            }

            $name = trim((string) ($row['stat'] ?? ''));
            if ($name !== '') {
                $stats[] = ['stat' => mb_substr($name, 0, 60), 'min' => (int) ($row['min'] ?? 0)];
            }
        }

        $sort = (string) $this->query('sort', 'relevance');

        return new CatalogSearchCriteria(
            query: $this->text('q'),
            levelMin: $this->number('level_min'),
            levelMax: $this->number('level_max'),
            slot: $this->text('slot'),
            typeId: $this->number('type'),
            setId: $this->number('set'),
            stats: array_slice($stats, 0, 6),
            sort: in_array($sort, CatalogSearchCriteria::SORTS, true) ? $sort : 'relevance',
            page: max(1, (int) $this->query('page', 1)),
        );
    }

    /** The set being built from the catalogue (`for_set`), validated by the controller against the user's sets. */
    public function forSetId(): ?int
    {
        return $this->number('for_set');
    }

    private function text(string $key): ?string
    {
        $value = $this->query($key);
        $value = is_string($value) ? trim($value) : '';

        return $value === '' ? null : mb_substr($value, 0, 100);
    }

    private function number(string $key): ?int
    {
        $value = $this->query($key);

        return is_numeric($value) ? max(0, (int) $value) : null;
    }
}
