<?php

namespace App\Actions\Admin;

use App\Domain\Admin\Exceptions\ReferenceInUse;
use App\Domain\Admin\ReferenceAdmin;
use App\Domain\Admin\ReferenceType;
use Illuminate\Database\Eloquent\ModelNotFoundException;

class DeleteReference
{
    public function __construct(private readonly ReferenceAdmin $references) {}

    /** @throws ReferenceInUse */
    public function handle(ReferenceType $type, int $id): void
    {
        $name = $this->references->nameOf($type, $id) ?? throw new ModelNotFoundException;

        if ($this->references->isInUse($type, $id)) {
            throw ReferenceInUse::forName($name);
        }

        $this->references->delete($type, $id);
    }
}
