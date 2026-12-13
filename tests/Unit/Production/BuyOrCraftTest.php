<?php

namespace Tests\Unit\Production;

use App\Domain\Production\BuyOrCraft;
use PHPUnit\Framework\TestCase;

class BuyOrCraftTest extends TestCase
{
    public function test_crafting_wins_when_cheaper(): void
    {
        $this->assertSame(['verdict' => 'craft', 'savings' => 20000], BuyOrCraft::decide(80000, false, 100000));
    }

    public function test_buying_wins_when_crafting_costs_more_or_the_same(): void
    {
        $this->assertSame(['verdict' => 'buy', 'savings' => -5000], BuyOrCraft::decide(105000, false, 100000));
        $this->assertSame(['verdict' => 'buy', 'savings' => 0], BuyOrCraft::decide(100000, false, 100000));
    }

    public function test_unknown_unless_both_sides_are_fully_known(): void
    {
        $unknown = ['verdict' => 'unknown', 'savings' => null];

        $this->assertSame($unknown, BuyOrCraft::decide(null, false, 100));
        $this->assertSame($unknown, BuyOrCraft::decide(50, true, 100));
        $this->assertSame($unknown, BuyOrCraft::decide(50, false, null));
    }
}
