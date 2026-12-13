<?php

namespace App\Domain\Admin\Exceptions;

use App\Domain\Shared\Exceptions\RuleViolation;

class CatalogSyncAlreadyRunning extends RuleViolation
{
    public static function create(): self
    {
        return new self(__('A catalogue synchronisation is already running.'));
    }

    public function field(): string
    {
        return 'sync';
    }
}
