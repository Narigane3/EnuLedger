<?php

namespace App\Actions\References;

use App\Models\BreedClass;
use App\Models\Server;

class ListCharacterReferences
{
    /**
     * Reference lists needed by the character form.
     *
     * @return array{breedClasses: array<int, array{id: int, name: string}>, servers: array<int, array{id: int, name: string}>}
     */
    public function handle(): array
    {
        return [
            'breedClasses' => BreedClass::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (BreedClass $c) => ['id' => $c->id, 'name' => $c->name])->all(),
            'servers' => Server::query()->orderBy('name')->get(['id', 'name'])
                ->map(fn (Server $s) => ['id' => $s->id, 'name' => $s->name])->all(),
        ];
    }
}
