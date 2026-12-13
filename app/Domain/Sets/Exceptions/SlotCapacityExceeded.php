<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class SlotCapacityExceeded extends RuleViolation
{
    public static function forSlot(string $slot, int $max): self
    {
        return new self(__('The slot ":slot" is full (maximum :max).', ['slot' => $slot, 'max' => $max]));
    }

    public function field(): string
    {
        return 'slot_id';
    }
}
