<?php

namespace App\Domain\Catalog;

use Illuminate\Support\Str;

/**
 * Pure mapping from the external API payloads to the rows of our schema.
 *
 * @phpstan-type EffectRow array{position: int, stat_ankama_id: int, stat_name: string, int_minimum: int, int_maximum: int, value: int, formatted: string, is_active: bool}
 * @phpstan-type ItemRow array{ankama_id: int, category: string, name: string, search_name: string, level: int, type_ankama_id: int|null, set_ankama_id: int|null, description: string|null, is_weapon: bool, pods: int|null, weapon: array<string, mixed>|null, conditions: array<string, mixed>|null, recipe: list<array<string, mixed>>|null, image_url: string|null, effects: list<EffectRow>}
 * @phpstan-type SetRow array{ankama_id: int, name: string, search_name: string, level: int, items_count: int, bonuses: list<array{pieces: int, stat_ankama_id: int, stat_name: string, int_minimum: int, int_maximum: int, value: int, formatted: string}>}
 * @phpstan-type TypeRow array{ankama_id: int, name: string, slot_slug: string|null}
 */
final class CatalogPayloadMapper
{
    public const UNNAMED_TYPE = 'Autre';

    /** @param array<string, string> $slotMap type name => slot slug */
    public function __construct(private readonly array $slotMap = []) {}

    /** Lower-cased, accent-free form used by the search. */
    public static function searchName(string $name): string
    {
        return Str::lower(Str::ascii($name));
    }

    /**
     * Value used by stat filters: the upper bound of a range, the single value otherwise.
     * The API flags single values with ignore_int_max (their int_maximum is a meaningless 0).
     *
     * @param  array<string, mixed>  $effect
     */
    public static function effectiveValue(array $effect): int
    {
        $min = (int) ($effect['int_minimum'] ?? 0);
        $max = (int) ($effect['int_maximum'] ?? 0);

        if (array_key_exists('ignore_int_max', $effect)) {
            return $effect['ignore_int_max'] ? $min : $max;
        }

        return $max > $min ? $max : $min;
    }

    /**
     * @param  array<string, mixed>  $item
     * @return TypeRow
     */
    public function type(array $item): array
    {
        $name = (string) ($item['type']['name'] ?? '');
        $name = $name === '' ? self::UNNAMED_TYPE : $name;

        return [
            'ankama_id' => (int) $item['type']['id'],
            'name' => $name,
            'slot_slug' => $this->slotMap[$name] ?? null,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return ItemRow
     */
    public function item(array $payload, string $category): array
    {
        $effects = [];
        foreach (array_values($payload['effects'] ?? []) as $position => $effect) {
            $effects[] = $this->effect($effect, $position);
        }

        $images = $payload['image_urls'] ?? [];

        return [
            'ankama_id' => (int) $payload['ankama_id'],
            'category' => $category,
            'name' => (string) $payload['name'],
            'search_name' => self::searchName((string) $payload['name']),
            'level' => (int) ($payload['level'] ?? 0),
            'type_ankama_id' => isset($payload['type']['id']) ? (int) $payload['type']['id'] : null,
            'set_ankama_id' => isset($payload['parent_set']['id']) ? (int) $payload['parent_set']['id'] : null,
            'description' => $payload['description'] ?? null,
            'is_weapon' => (bool) ($payload['is_weapon'] ?? false),
            'pods' => isset($payload['pods']) ? (int) $payload['pods'] : null,
            'weapon' => $this->weapon($payload),
            'conditions' => ! empty($payload['conditions']) ? $payload['conditions'] : null,
            'recipe' => ! empty($payload['recipe']) ? array_values($payload['recipe']) : null,
            'image_url' => $images['sd'] ?? $images['icon'] ?? null,
            'effects' => $effects,
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return SetRow
     */
    public function set(array $payload): array
    {
        $bonuses = [];

        foreach (($payload['effects'] ?? []) as $pieces => $effects) {
            foreach (($effects ?? []) as $effect) {
                $bonuses[] = [
                    'pieces' => (int) $pieces,
                    'stat_ankama_id' => (int) $effect['type']['id'],
                    'stat_name' => (string) $effect['type']['name'],
                    'int_minimum' => (int) $effect['int_minimum'],
                    'int_maximum' => (int) $effect['int_maximum'],
                    'value' => self::effectiveValue($effect),
                    'formatted' => (string) ($effect['formatted'] ?? ''),
                ];
            }
        }

        return [
            'ankama_id' => (int) $payload['ankama_id'],
            'name' => (string) $payload['name'],
            'search_name' => self::searchName((string) $payload['name']),
            'level' => (int) ($payload['level'] ?? 0),
            'items_count' => (int) ($payload['items'] ?? 0),
            'bonuses' => $bonuses,
        ];
    }

    /**
     * @param  array<string, mixed>  $effect
     * @return EffectRow
     */
    private function effect(array $effect, int $position): array
    {
        return [
            'position' => $position,
            'stat_ankama_id' => (int) $effect['type']['id'],
            'stat_name' => (string) $effect['type']['name'],
            'int_minimum' => (int) $effect['int_minimum'],
            'int_maximum' => (int) $effect['int_maximum'],
            'value' => self::effectiveValue($effect),
            'formatted' => (string) ($effect['formatted'] ?? ''),
            'is_active' => (bool) ($effect['type']['is_active'] ?? false),
        ];
    }

    /**
     * @param  array<string, mixed>  $payload
     * @return array<string, mixed>|null
     */
    private function weapon(array $payload): ?array
    {
        $keys = ['ap_cost', 'range', 'critical_hit_probability', 'critical_hit_bonus', 'max_cast_per_turn'];
        $weapon = array_intersect_key($payload, array_flip($keys));

        return $weapon === [] ? null : $weapon;
    }
}
