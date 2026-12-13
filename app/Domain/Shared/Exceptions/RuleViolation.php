<?php

namespace App\Domain\Shared\Exceptions;

use DomainException;

/**
 * Base of every business-rule violation. The HTTP adapter maps it to a validation error
 * on the field returned by field() (see bootstrap/app.php).
 */
abstract class RuleViolation extends DomainException
{
    abstract public function field(): string;
}
