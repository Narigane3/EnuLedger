<?php

namespace App\Domain\Trash;

/** Soft-deleted data can be restored for 30 days, then it is purged (CDC §6 rule 6). */
final class TrashPolicy
{
    public const RETENTION_DAYS = 30;

    public static function daysLeft(\DateTimeInterface $deletedAt, ?\DateTimeInterface $now = null): int
    {
        $now ??= new \DateTimeImmutable;
        $elapsed = (int) floor(($now->getTimestamp() - $deletedAt->getTimestamp()) / 86400);

        return max(0, self::RETENTION_DAYS - $elapsed);
    }
}
