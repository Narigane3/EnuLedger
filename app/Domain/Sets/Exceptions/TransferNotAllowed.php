<?php

namespace App\Domain\Sets\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class TransferNotAllowed extends RuleViolation
{
    public static function sameSet(): self
    {
        return new self(__('The item is already in this set.'));
    }

    public static function notTransferable(): self
    {
        return new self(__('Only an item that has been bought can be transferred.'));
    }

    public static function otherServer(): self
    {
        return new self(__('An item can only be transferred to a character on the same server.'));
    }

    public static function otherOwner(): self
    {
        return new self(__('An item can only be transferred between your own characters.'));
    }

    public function field(): string
    {
        return 'target_set_id';
    }
}
