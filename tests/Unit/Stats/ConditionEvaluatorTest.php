<?php

namespace Tests\Unit\Stats;

use App\Domain\Stats\ConditionEvaluator;
use App\Domain\Stats\ConstraintKind;
use App\Domain\Stats\ConstraintResult;
use App\Domain\Stats\ConstraintStatus;
use PHPUnit\Framework\TestCase;

class ConditionEvaluatorTest extends TestCase
{
    /** @return array<string, mixed> */
    private static function leaf(string $element, string $operator, int $value): array
    {
        return ['condition' => ['operator' => $operator, 'int_value' => $value, 'element' => ['name' => $element, 'id' => 1]], 'is_operand' => true];
    }

    /**
     * @param  list<array<string, mixed>>  $children
     * @return array<string, mixed>
     */
    private static function node(string $relation, array $children): array
    {
        return ['is_operand' => false, 'relation' => $relation, 'children' => $children];
    }

    /** @param list<ConstraintResult> $results */
    private static function statuses(array $results): array
    {
        return array_map(fn (ConstraintResult $r) => $r->status, $results);
    }

    public function test_no_condition_gives_no_result(): void
    {
        $evaluator = new ConditionEvaluator;

        $this->assertSame([], $evaluator->evaluate(null, [], 100));
        $this->assertSame([], $evaluator->evaluate([], [], 100));
        $this->assertTrue($evaluator->isSatisfied(null, [], 100));
    }

    public function test_greater_than_is_strict(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::leaf('Force', '>', 99);

        $at99 = $evaluator->evaluate($tree, ['Force' => 99], 200)[0];
        $this->assertSame(ConstraintStatus::Fail, $at99->status);
        $this->assertSame(1, $at99->missing);
        $this->assertSame('Force > 99', $at99->label);
        $this->assertSame(ConstraintKind::Characteristic, $at99->kind);
        $this->assertSame('Force', $at99->stat);
        $this->assertSame(99, $at99->actual);
        $this->assertSame(99, $at99->required);

        $at100 = $evaluator->evaluate($tree, ['Force' => 100], 200)[0];
        $this->assertSame(ConstraintStatus::Ok, $at100->status);
        $this->assertNull($at100->missing);
    }

    public function test_missing_points_are_reported(): void
    {
        $result = (new ConditionEvaluator)->evaluate(self::leaf('Agilité', '>', 99), ['Agilité' => 85], 200)[0];

        $this->assertSame(15, $result->missing);
    }

    public function test_lower_than_is_strict_and_reports_the_excess(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::leaf('PM', '<', 5);

        $this->assertSame(ConstraintStatus::Ok, $evaluator->evaluate($tree, ['PM' => 4], 100)[0]->status);

        $fail = $evaluator->evaluate($tree, ['PM' => 5], 100)[0];
        $this->assertSame(ConstraintStatus::Fail, $fail->status);
        $this->assertSame(1, $fail->missing, 'one point too many');

        $this->assertSame(3, $evaluator->evaluate($tree, ['PM' => 7], 100)[0]->missing);
    }

    public function test_equal_operator(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::leaf('Chance', '=', 50);

        $this->assertSame(ConstraintStatus::Ok, $evaluator->evaluate($tree, ['Chance' => 50], 100)[0]->status);

        $fail = $evaluator->evaluate($tree, ['Chance' => 45], 100)[0];
        $this->assertSame(ConstraintStatus::Fail, $fail->status);
        $this->assertSame(5, $fail->missing);
    }

    public function test_inclusive_operators_and_unknown_operator(): void
    {
        $evaluator = new ConditionEvaluator;

        $this->assertSame(ConstraintStatus::Ok, $evaluator->evaluate(self::leaf('Force', '>=', 10), ['Force' => 10], 1)[0]->status);
        $this->assertSame(ConstraintStatus::Fail, $evaluator->evaluate(self::leaf('Force', '<=', 10), ['Force' => 11], 1)[0]->status);
        $this->assertSame(ConstraintStatus::Ok, $evaluator->evaluate(self::leaf('Force', '!=', 10), ['Force' => 11], 1)[0]->status);
        $this->assertSame(ConstraintStatus::Unknown, $evaluator->evaluate(self::leaf('Force', '~', 10), ['Force' => 11], 1)[0]->status);
    }

    public function test_absent_stat_counts_as_zero(): void
    {
        $result = (new ConditionEvaluator)->evaluate(self::leaf('Intelligence', '>', 0), [], 100)[0];

        $this->assertSame(ConstraintStatus::Fail, $result->status);
        $this->assertSame(0, $result->actual);
    }

    public function test_level_condition_uses_the_reference_level(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::leaf(ConditionEvaluator::LEVEL_ELEMENT, '=', 150);

        $fail = $evaluator->evaluate($tree, [], 140)[0];
        $this->assertSame(ConstraintKind::Level, $fail->kind);
        $this->assertSame(ConstraintStatus::Fail, $fail->status);
        $this->assertSame('Niveau 150', $fail->label);
        $this->assertSame(10, $fail->missing);
        $this->assertSame(140, $fail->actual);

        $this->assertSame(ConstraintStatus::Ok, $evaluator->evaluate($tree, [], 150)[0]->status);
        $this->assertSame(ConstraintStatus::Ok, $evaluator->evaluate($tree, [], 200)[0]->status);
    }

    public function test_unevaluable_elements_are_unknown_and_never_block(): void
    {
        $evaluator = new ConditionEvaluator;

        foreach (['Bonus de panoplies' => '<', 'Être abonné' => '=', "Niveau d'alignement" => '>', 'Kamas' => '>'] as $element => $operator) {
            $tree = self::leaf($element, $operator, 3);
            $result = $evaluator->evaluate($tree, [], 100)[0];

            $this->assertSame(ConstraintKind::Other, $result->kind, $element);
            $this->assertSame(ConstraintStatus::Unknown, $result->status, $element);
            $this->assertSame("$element $operator 3", $result->raw);
            $this->assertSame("$element $operator 3", $result->label);
            $this->assertTrue($evaluator->isSatisfied($tree, [], 100), $element);
        }
    }

    public function test_and_requires_every_leaf(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::node('and', [self::leaf('PA', '<', 12), self::leaf('PM', '<', 6)]);

        $this->assertTrue($evaluator->isSatisfied($tree, ['PA' => 11, 'PM' => 5], 100));
        $this->assertFalse($evaluator->isSatisfied($tree, ['PA' => 11, 'PM' => 6], 100));

        $statuses = self::statuses($evaluator->evaluate($tree, ['PA' => 11, 'PM' => 6], 100));
        $this->assertSame([ConstraintStatus::Ok, ConstraintStatus::Fail], $statuses);
    }

    public function test_or_needs_a_single_leaf_and_marks_the_other_branches_as_alternatives(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::node('or', [self::leaf('Force', '>', 99), self::leaf('Chance', '>', 99)]);

        $this->assertTrue($evaluator->isSatisfied($tree, ['Force' => 120, 'Chance' => 10], 100));

        $results = $evaluator->evaluate($tree, ['Force' => 120, 'Chance' => 10], 100);
        $this->assertCount(2, $results, 'both leaves are listed');
        $this->assertSame(ConstraintStatus::Ok, $results[0]->status);
        $this->assertSame(ConstraintStatus::Ok, $results[1]->status, 'a satisfied or is not a violation');
        $this->assertSame('Chance > 99'.ConditionEvaluator::ALTERNATIVE_SUFFIX, $results[1]->label);
        $this->assertNull($results[1]->missing);
    }

    public function test_a_failing_or_keeps_every_leaf_failing(): void
    {
        $evaluator = new ConditionEvaluator;
        $tree = self::node('or', [self::leaf('Force', '>', 99), self::leaf('Chance', '>', 99)]);

        $this->assertFalse($evaluator->isSatisfied($tree, ['Force' => 50, 'Chance' => 10], 100));
        $this->assertSame(
            [ConstraintStatus::Fail, ConstraintStatus::Fail],
            self::statuses($evaluator->evaluate($tree, ['Force' => 50, 'Chance' => 10], 100)),
        );
    }

    public function test_nested_trees(): void
    {
        $evaluator = new ConditionEvaluator;
        // (PA < 12 and PM < 6) and Sagesse > 99   -- shape seen on real items
        $tree = self::node('and', [
            self::node('and', [self::leaf('PA', '<', 12), self::leaf('PM', '<', 6)]),
            self::leaf('Sagesse', '>', 99),
        ]);

        $this->assertCount(3, $evaluator->evaluate($tree, ['PA' => 6, 'PM' => 3, 'Sagesse' => 100], 100));
        $this->assertTrue($evaluator->isSatisfied($tree, ['PA' => 6, 'PM' => 3, 'Sagesse' => 100], 100));
        $this->assertFalse($evaluator->isSatisfied($tree, ['PA' => 6, 'PM' => 3, 'Sagesse' => 99], 100));

        // or inside and
        $mixed = self::node('and', [
            self::leaf('Vitalité', '>', 10),
            self::node('or', [self::leaf('Force', '>', 99), self::leaf('Agilité', '>', 99)]),
        ]);
        $this->assertTrue($evaluator->isSatisfied($mixed, ['Vitalité' => 11, 'Agilité' => 100], 100));
        $this->assertFalse($evaluator->isSatisfied($mixed, ['Vitalité' => 11, 'Agilité' => 50], 100));
        $this->assertFalse($evaluator->isSatisfied($mixed, ['Vitalité' => 5, 'Agilité' => 100], 100));
    }
}
