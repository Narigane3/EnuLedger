<?php

namespace App\Actions\Trash;

use App\Domain\Trash\TrashPolicy;
use App\Domain\Trash\TrashRepository;
use App\Models\Character;
use App\Models\EquipmentSet;
use App\Models\User;

class ListTrash
{
    public function __construct(private readonly TrashRepository $trash) {}

    /**
     * @return array{characters: array<int, array<string, mixed>>, sets: array<int, array<string, mixed>>}
     */
    public function handle(User $user): array
    {
        return [
            'characters' => $this->trash->deletedCharacters($user->id)
                ->map(fn (Character $c) => [
                    'id' => $c->id,
                    'name' => $c->name,
                    'breedClass' => $c->breedClass->name,
                    'server' => $c->server->name,
                    'deletedAt' => $c->deleted_at?->toIso8601String(),
                    'daysLeft' => $c->deleted_at === null ? 0 : TrashPolicy::daysLeft($c->deleted_at),
                ])->values()->all(),
            'sets' => $this->trash->deletedSets($user->id)
                ->map(fn (EquipmentSet $s) => [
                    'id' => $s->id,
                    'name' => $s->name,
                    'characterName' => $s->character->name,
                    'deletedAt' => $s->deleted_at?->toIso8601String(),
                    'daysLeft' => $s->deleted_at === null ? 0 : TrashPolicy::daysLeft($s->deleted_at),
                ])->values()->all(),
        ];
    }
}
