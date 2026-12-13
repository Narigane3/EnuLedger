<?php

namespace App\Domain\Production;

/** Maps a catalogue item type to the profession that crafts it (config/professions.php, an assumption to verify). */
final class ProfessionResolver
{
    public const OTHER = 'other';

    /** @param array<string, array{name: string, types: list<string>}> $professions */
    public function __construct(private readonly array $professions) {}

    /** @return array{key: string, name: string} */
    public function forType(?string $typeName): array
    {
        foreach ($this->professions as $key => $profession) {
            if ($typeName !== null && in_array($typeName, $profession['types'], true)) {
                return ['key' => $key, 'name' => $profession['name']];
            }
        }

        return ['key' => self::OTHER, 'name' => 'Autre'];
    }

    /** @return list<string> catalogue type names of a profession; empty for unknown keys */
    public function typesOf(string $key): array
    {
        return $this->professions[$key]['types'] ?? [];
    }

    /** @return list<string> every type name mapped to some profession */
    public function mappedTypes(): array
    {
        return array_values(array_unique(array_merge(...array_map(fn (array $p) => $p['types'], array_values($this->professions)) ?: [[]])));
    }

    /** @return list<array{key: string, name: string}> */
    public function all(): array
    {
        $list = [];
        foreach ($this->professions as $key => $profession) {
            $list[] = ['key' => $key, 'name' => $profession['name']];
        }
        $list[] = ['key' => self::OTHER, 'name' => 'Autre'];

        return $list;
    }

    public function exists(string $key): bool
    {
        return $key === self::OTHER || isset($this->professions[$key]);
    }
}
