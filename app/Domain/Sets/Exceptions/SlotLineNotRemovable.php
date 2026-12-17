<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class SlotLineNotRemovable extends RuleViolation
{
    public static function forSlot(string $slot): self
    {
        return new self(__('The ":slot" line cannot be removed.', ['slot' => $slot]));
    }

    public function field(): string
    {
        return 'slot_id';
    }
}
