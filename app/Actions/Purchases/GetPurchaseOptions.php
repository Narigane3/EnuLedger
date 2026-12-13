<?php

namespace App\Actions\Purchases;

use App\Domain\Purchases\PurchaseSort;
use App\Domain\Purchases\PurchaseSource;
use App\Models\User;

class GetPurchaseOptions
{
    public function __construct(private readonly PurchaseSource $source) {}

    /**
     * @return array{characters: list<array{id: int, name: string}>, sets: list<array{id: int, name: string, characterId: int}>, sorts: list<array{value: string, label: string}>}
     */
    public function handle(User $user): array
    {
        return [
            'characters' => $this->source->characters($user->id),
            'sets' => $this->source->sets($user->id),
            'sorts' => array_map(
                fn (PurchaseSort $sort) => ['value' => $sort->value, 'label' => $sort->label()],
                PurchaseSort::cases(),
            ),
        ];
    }
}
