<?php

namespace Tests\Unit\Catalog;

use App\Domain\Catalog\ConditionFormatter;
use PHPUnit\Framework\TestCase;

class ConditionFormatterTest extends TestCase
{
    private function leaf(string $element, string $operator, int $value): array
    {
        return ['condition' => ['operator' => $operator, 'int_value' => $value, 'element' => ['name' => $element, 'id' => 1]], 'is_operand' => true];
    }

    public function test_empty_conditions_give_no_text(): void
    {
        $this->assertNull(ConditionFormatter::format(null));
        $this->assertNull(ConditionFormatter::format([]));
        $this->assertNull(ConditionFormatter::format(['relation' => 'and', 'children' => [], 'is_operand' => false]));
    }

    public function test_single_condition(): void
    {
        $this->assertSame('PM < 5', ConditionFormatter::format($this->leaf('PM', '<', 5)));
        $this->assertSame('Force > 99', ConditionFormatter::format($this->leaf('Force', '>', 99)));
    }

    public function test_and_and_or_relations(): void
    {
        $and = ['relation' => 'and', 'is_operand' => false, 'children' => [$this->leaf('Force', '>', 99), $this->leaf('PM', '<', 5)]];
        $or = [...$and, 'relation' => 'or'];

        $this->assertSame('Force > 99 et PM < 5', ConditionFormatter::format($and));
        $this->assertSame('Force > 99 ou PM < 5', ConditionFormatter::format($or));
    }

    public function test_nested_groups_are_wrapped_in_parentheses(): void
    {
        $tree = ['relation' => 'and', 'is_operand' => false, 'children' => [
            ['relation' => 'and', 'is_operand' => false, 'children' => [$this->leaf('PA', '<', 12), $this->leaf('PM', '<', 6)]],
            $this->leaf('Sagesse', '>', 99),
        ]];

        $this->assertSame('(PA < 12 et PM < 6) et Sagesse > 99', ConditionFormatter::format($tree));

        $mixed = ['relation' => 'or', 'is_operand' => false, 'children' => [
            $this->leaf('Chance', '>', 50),
            ['relation' => 'and', 'is_operand' => false, 'children' => [$this->leaf('Agilité', '>', 10), $this->leaf('Force', '<', 5)]],
        ]];

        $this->assertSame('Chance > 50 ou (Agilité > 10 et Force < 5)', ConditionFormatter::format($mixed));
    }

    public function test_a_group_with_a_single_child_is_not_wrapped(): void
    {
        $tree = ['relation' => 'and', 'is_operand' => false, 'children' => [
            ['relation' => 'or', 'is_operand' => false, 'children' => [$this->leaf('Force', '>', 1)]],
            $this->leaf('PM', '<', 5),
        ]];

        $this->assertSame('Force > 1 et PM < 5', ConditionFormatter::format($tree));
    }

    public function test_labels_carrying_their_value_and_unknown_elements(): void
    {
        $this->assertSame('Être niveau 200 ou plus', ConditionFormatter::format($this->leaf('Être niveau {0} ou plus', '<', 200)));
        $this->assertSame('Bonus de panoplies < 2', ConditionFormatter::format($this->leaf('Bonus de panoplies', '<', 2)));
        $this->assertSame('Élément inventé = 3', ConditionFormatter::format($this->leaf('Élément inventé', '=', 3)));
    }
}
