<?php

namespace Tests\Unit\Sets;

use App\Domain\Sets\Exceptions\InvalidStatusTransition;
use App\Domain\Sets\ItemStatus;
use App\Domain\Sets\ItemStatusMachine;
use Tests\TestCase;

class ItemStatusMachineTest extends TestCase
{
    public function test_sold_is_reachable_only_from_for_sale(): void
    {
        ItemStatusMachine::assertCanTransition(ItemStatus::ForSale, ItemStatus::Sold);

        foreach ([ItemStatus::ToBuy, ItemStatus::Bought, ItemStatus::Equipped] as $from) {
            try {
                ItemStatusMachine::assertCanTransition($from, ItemStatus::Sold);
                $this->fail("{$from->value} -> sold should be refused");
            } catch (InvalidStatusTransition $e) {
                $this->assertSame('status', $e->field());
            }
        }
    }

    public function test_staying_on_the_same_status_is_allowed(): void
    {
        foreach (ItemStatus::cases() as $status) {
            ItemStatusMachine::assertCanTransition($status, $status);
        }

        $this->addToAssertionCount(1);
    }

    public function test_other_transitions_are_free_including_corrections_from_sold(): void
    {
        ItemStatusMachine::assertCanTransition(ItemStatus::Sold, ItemStatus::ForSale);
        ItemStatusMachine::assertCanTransition(ItemStatus::Sold, ItemStatus::Equipped);
        ItemStatusMachine::assertCanTransition(ItemStatus::ToBuy, ItemStatus::Equipped);
        ItemStatusMachine::assertCanTransition(ItemStatus::Equipped, ItemStatus::ToBuy);

        $this->addToAssertionCount(1);
    }

    public function test_allowed_from_lists_sold_only_for_items_for_sale(): void
    {
        $this->assertContains(ItemStatus::Sold, ItemStatusMachine::allowedFrom(ItemStatus::ForSale));
        $this->assertContains(ItemStatus::Sold, ItemStatusMachine::allowedFrom(ItemStatus::Sold));

        foreach ([ItemStatus::ToBuy, ItemStatus::Bought, ItemStatus::Equipped] as $from) {
            $allowed = ItemStatusMachine::allowedFrom($from);
            $this->assertNotContains(ItemStatus::Sold, $allowed);
            $this->assertContains($from, $allowed);
            $this->assertCount(4, $allowed);
        }
    }
}
