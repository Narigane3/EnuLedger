<?php

namespace App\Domain\Admin;

/** Port: maintenance of the reference data (classes, servers, equipment slots). */
interface ReferenceAdmin
{
    /**
     * @return array<int, array<string, mixed>> rows ready for the admin page, with their usage count
     */
    public function list(ReferenceType $type): array;

    public function slugExists(ReferenceType $type, string $slug, ?int $ignoreId = null): bool;

    public function create(ReferenceType $type, ReferenceData $data, string $slug): int;

    public function update(ReferenceType $type, int $id, ReferenceData $data, ?string $slug): void;

    /** Name of the entry, null when it does not exist. */
    public function nameOf(ReferenceType $type, int $id): ?string;

    /** Anything (even soft-deleted rows) that still references the entry. */
    public function isInUse(ReferenceType $type, int $id): bool;

    public function delete(ReferenceType $type, int $id): void;
}
