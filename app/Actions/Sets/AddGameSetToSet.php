<?php

namespace App\Actions\Sets;

use App\Domain\Sets\Exceptions\NothingToAdd;
use App\Domain\Shared\Exceptions\RuleViolation;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Models\EquipmentSet;
use App\Models\GameSet;
use App\Models\User;
use Illuminate\Support\Facades\DB;

class AddGameSetToSet
{
    public function __construct(private readonly AddCatalogItemToSet $addItem) {}

    /**
     * Adds every piece of a panoplie. A piece that cannot be added (already there, no slot, slot full)
     * is skipped with its reason; the whole call only fails when nothing at all could be added.
     *
     * @return array{added: list<string>, skipped: list<array{name: string, reason: string}>}
     *
     * @throws NothingToAdd
     */
    public function handle(EquipmentSet $set, GameSet $gameSet, ?User $actor = null): array
    {
        $result = DB::transaction(function () use ($set, $gameSet, $actor) {
            $added = [];
            $skipped = [];

            foreach ($gameSet->items()->get() as $piece) {
                try {
                    $this->addItem->handle($set, $piece, $actor, notify: false);
                    $added[] = $piece->name;
                } catch (RuleViolation $e) {
                    $skipped[] = ['name' => $piece->name, 'reason' => $e->getMessage()];
                }
            }

            if ($added === []) {
                throw NothingToAdd::create();
            }

            return ['added' => $added, 'skipped' => $skipped];
        });

        event(new EquipmentSetChanged($set->id, 'panoplie.added'));

        return $result;
    }
}
