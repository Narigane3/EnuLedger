<?php

namespace App\Domain\Catalog;

final readonly class CatalogSearchCriteria
{
    public const SORTS = ['relevance', 'name', 'level_asc', 'level_desc'];

    public const PER_PAGE = 24;

    /**
     * @param  list<array{stat: string, min: int}>  $stats  every filter must match ("Agilité >= 60")
     */
    public function __construct(
        public ?string $query = null,
        public ?int $levelMin = null,
        public ?int $levelMax = null,
        public ?string $slot = null,
        public ?int $typeId = null,
        public ?int $setId = null,
        public array $stats = [],
        public string $sort = 'relevance',
        public int $page = 1,
        public int $perPage = self::PER_PAGE,
    ) {}

    /**
     * Individual lower-cased, accent-free words of the query.
     *
     * @return list<string>
     */
    public function words(): array
    {
        $normalized = CatalogPayloadMapper::searchName(trim((string) $this->query));

        return $normalized === '' ? [] : array_values(array_filter(preg_split('/\s+/', $normalized) ?: []));
    }
}
