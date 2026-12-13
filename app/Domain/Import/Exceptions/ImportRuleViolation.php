<?php

namespace App\Domain\Import\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class ImportRuleViolation extends RuleViolation
{
    public function __construct(string $message, private readonly string $field = 'lines')
    {
        parent::__construct($message);
    }

    public static function unknownSlot(string $slug): self
    {
        return new self(__('Unknown place ":slug".', ['slug' => $slug]));
    }

    public static function positionOutOfRange(string $slot, int $position, int $max): self
    {
        return new self(__('Place ":slot" has no position :position (maximum :max).', ['slot' => $slot, 'position' => $position, 'max' => $max]));
    }

    public static function placeUsedTwice(string $slot, int $position): self
    {
        return new self(__('Place ":slot" position :position is used by two lines.', ['slot' => $slot, 'position' => $position]));
    }

    public static function priceRequired(string $name, string $status): self
    {
        return new self(__('":name": a resale price is required for the status ":status".', ['name' => $name, 'status' => $status]));
    }

    public static function setName(string $message): self
    {
        return new self($message, 'set_name');
    }

    public function field(): string
    {
        return $this->field;
    }
}
