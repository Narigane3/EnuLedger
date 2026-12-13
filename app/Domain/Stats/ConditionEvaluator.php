<?php

namespace App\Domain\Stats;

/**
 * Evaluates the raw equipment-condition tree of a catalogue item.
 *
 * Tree shapes (verified on the real API data): a leaf is
 * {condition: {operator: '<'|'>'|'=', int_value, element: {name, id}}, is_operand: true}; a node is
 * {relation: 'and'|'or', children: [...], is_operand: false}, nested to any depth.
 *
 * Semantics follow the game: ">" is strictly greater ("Force > 99" needs 100), "<" strictly lower.
 * - Characteristic elements (Force, Intelligence, Agilité, Chance, Vitalité, Sagesse, PA, PM) are compared with the
 *   given totals. For "<" conditions, `missing` is the excess to remove (how far above the allowed maximum).
 * - "Être niveau {0} ou plus" is a level condition: satisfied when the reference level >= int_value (operator ignored).
 * - Anything else ("Bonus de panoplies", "Être abonné", "Niveau d'alignement", "Kamas"...) cannot be evaluated: kind
 *   Other, status Unknown, with the readable raw text. Unknown leaves never make a tree fail.
 *
 * The result is a list of LEAVES. In an "or" node that is satisfied through one branch, the leaves of the other
 * (failing) branches are kept in the list but downgraded to Ok with the label suffix " (alternative)", so that they
 * are shown without being counted as violations.
 */
final class ConditionEvaluator
{
    public const LEVEL_ELEMENT = 'Être niveau {0} ou plus';

    public const ALTERNATIVE_SUFFIX = ' (alternative)';

    private const CHARACTERISTICS = ['Force', 'Intelligence', 'Agilité', 'Chance', 'Vitalité', 'Sagesse', 'PA', 'PM'];

    /**
     * @param  array<string, mixed>|null  $tree
     * @param  array<string, int>  $totals  total per stat WITHOUT the evaluated item's own contribution
     * @return list<ConstraintResult>
     */
    public function evaluate(?array $tree, array $totals, int $referenceLevel): array
    {
        if ($tree === null || $tree === []) {
            return [];
        }

        return $this->node($tree, $totals, $referenceLevel)[1];
    }

    /**
     * Whether the whole tree is satisfied. Unknown leaves are treated as satisfied (they cannot block).
     *
     * @param  array<string, mixed>|null  $tree
     * @param  array<string, int>  $totals
     */
    public function isSatisfied(?array $tree, array $totals, int $referenceLevel): bool
    {
        if ($tree === null || $tree === []) {
            return true;
        }

        return $this->node($tree, $totals, $referenceLevel)[0];
    }

    /**
     * @param  array<string, mixed>  $node
     * @param  array<string, int>  $totals
     * @return array{0: bool, 1: list<ConstraintResult>}
     */
    private function node(array $node, array $totals, int $level): array
    {
        if (isset($node['condition']) && is_array($node['condition'])) {
            $result = $this->leaf($node['condition'], $totals, $level);

            return [$result->status !== ConstraintStatus::Fail, [$result]];
        }

        $children = isset($node['children']) && is_array($node['children']) ? $node['children'] : [];
        $isOr = ($node['relation'] ?? 'and') === 'or';

        $evaluated = [];
        foreach ($children as $child) {
            if (is_array($child)) {
                $evaluated[] = $this->node($child, $totals, $level);
            }
        }

        if ($evaluated === []) {
            return [true, []];
        }

        $satisfied = $isOr
            ? count(array_filter($evaluated, fn (array $e) => $e[0])) > 0
            : count(array_filter($evaluated, fn (array $e) => ! $e[0])) === 0;

        $leaves = [];
        foreach ($evaluated as [$childSatisfied, $childLeaves]) {
            $downgrade = $isOr && $satisfied && ! $childSatisfied;
            foreach ($childLeaves as $leaf) {
                $leaves[] = $downgrade ? $this->asAlternative($leaf) : $leaf;
            }
        }

        return [$satisfied, $leaves];
    }

    /**
     * @param  array<string, mixed>  $condition
     * @param  array<string, int>  $totals
     */
    private function leaf(array $condition, array $totals, int $level): ConstraintResult
    {
        $operator = is_string($condition['operator'] ?? null) ? $condition['operator'] : '?';
        $value = isset($condition['int_value']) && is_numeric($condition['int_value']) ? (int) $condition['int_value'] : 0;
        $element = $condition['element'] ?? [];
        $name = is_array($element) && is_string($element['name'] ?? null) ? $element['name'] : '?';
        $text = "$name $operator $value";

        if ($name === self::LEVEL_ELEMENT) {
            $ok = $level >= $value;

            return new ConstraintResult(
                ConstraintKind::Level,
                $ok ? ConstraintStatus::Ok : ConstraintStatus::Fail,
                "Niveau $value",
                required: $value,
                actual: $level,
                missing: $ok ? null : $value - $level,
            );
        }

        if (! in_array($name, self::CHARACTERISTICS, true)) {
            return new ConstraintResult(ConstraintKind::Other, ConstraintStatus::Unknown, $text, raw: $text);
        }

        $actual = $totals[$name] ?? 0;
        $ok = match ($operator) {
            '>' => $actual > $value,
            '<' => $actual < $value,
            '=' => $actual === $value,
            '>=' => $actual >= $value,
            '<=' => $actual <= $value,
            '!=' => $actual !== $value,
            default => null,
        };

        if ($ok === null) {
            return new ConstraintResult(ConstraintKind::Other, ConstraintStatus::Unknown, $text, raw: $text);
        }

        $missing = match ($operator) {
            '>' => $value + 1 - $actual,
            '>=' => $value - $actual,
            '<' => $actual - $value + 1,
            '<=' => $actual - $value,
            '=' => abs($value - $actual),
            default => null,
        };

        return new ConstraintResult(
            ConstraintKind::Characteristic,
            $ok ? ConstraintStatus::Ok : ConstraintStatus::Fail,
            $text,
            required: $value,
            actual: $actual,
            missing: $ok ? null : $missing,
            stat: $name,
        );
    }

    private function asAlternative(ConstraintResult $leaf): ConstraintResult
    {
        if ($leaf->status !== ConstraintStatus::Fail) {
            return $leaf;
        }

        return new ConstraintResult(
            $leaf->kind,
            ConstraintStatus::Ok,
            $leaf->label.self::ALTERNATIVE_SUFFIX,
            $leaf->required,
            $leaf->actual,
            null,
            $leaf->stat,
            $leaf->raw,
        );
    }
}
