<?php

namespace App\Domain\Catalog;

/**
 * Renders the equipment condition tree of the API as French text, e.g. "Force > 99 et PM < 5".
 * Nested groups are wrapped in parentheses. Unknown elements are displayed as they come.
 * The tree itself stays stored untouched: lot L5b evaluates it.
 */
final class ConditionFormatter
{
    /** @param array<string, mixed>|null $tree */
    public static function format(?array $tree): ?string
    {
        if ($tree === null || $tree === []) {
            return null;
        }

        $text = self::node($tree, true);

        return $text === '' ? null : $text;
    }

    /** @param array<string, mixed> $node */
    private static function node(array $node, bool $root): string
    {
        if (isset($node['condition']) && is_array($node['condition'])) {
            return self::leaf($node['condition']);
        }

        $children = array_values(array_filter(
            array_map(fn ($child) => is_array($child) ? self::node($child, false) : '', $node['children'] ?? []),
            fn (string $text) => $text !== '',
        ));

        if ($children === []) {
            return '';
        }

        $separator = ($node['relation'] ?? 'and') === 'or' ? ' ou ' : ' et ';
        $text = implode($separator, $children);

        return $root || count($children) === 1 ? $text : "($text)";
    }

    /** @param array<string, mixed> $condition */
    private static function leaf(array $condition): string
    {
        $name = (string) ($condition['element']['name'] ?? '?');
        $value = $condition['int_value'] ?? null;
        $operator = (string) ($condition['operator'] ?? '');

        // Some elements carry their value in the label: "Être niveau {0} ou plus".
        if (str_contains($name, '{0}')) {
            return str_replace('{0}', (string) $value, $name);
        }

        return trim("$name $operator $value");
    }
}
