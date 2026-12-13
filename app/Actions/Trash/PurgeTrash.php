<?php

namespace App\Actions\Trash;

use App\Domain\Trash\TrashPolicy;
use App\Domain\Trash\TrashRepository;
use Carbon\CarbonImmutable;

class PurgeTrash
{
    public function __construct(private readonly TrashRepository $trash) {}

    /**
     * Permanently deletes what has been in the trash for more than the retention period.
     *
     * @return array{items: int, sets: int, characters: int}
     */
    public function handle(int $retentionDays = TrashPolicy::RETENTION_DAYS, ?CarbonImmutable $now = null): array
    {
        $now ??= CarbonImmutable::now();

        return $this->trash->purgeDeletedBefore($now->subDays($retentionDays));
    }
}
