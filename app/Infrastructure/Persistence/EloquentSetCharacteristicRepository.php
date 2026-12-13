<?php

namespace App\Infrastructure\Persistence;

use App\Domain\Stats\CharacteristicInput;
use App\Domain\Stats\CharacteristicSource;
use App\Domain\Stats\Ports\SetCharacteristicRepository;
use App\Models\EquipmentSet;
use App\Models\SetCharacteristic;
use Illuminate\Support\Facades\DB;

class EloquentSetCharacteristicRepository implements SetCharacteristicRepository
{
    public function forSet(EquipmentSet $set): array
    {
        return array_values(SetCharacteristic::query()
            ->where('equipment_set_id', $set->id)
            ->orderBy('id')
            ->get()
            ->map(fn (SetCharacteristic $c) => new CharacteristicInput($c->stat, CharacteristicSource::from($c->source), $c->value))
            ->all());
    }

    public function replaceForSet(EquipmentSet $set, array $characteristics): void
    {
        DB::transaction(function () use ($set, $characteristics) {
            SetCharacteristic::query()->where('equipment_set_id', $set->id)->delete();

            foreach ($characteristics as $input) {
                SetCharacteristic::create([
                    'equipment_set_id' => $set->id,
                    'stat' => $input->stat,
                    'source' => $input->source->value,
                    'value' => $input->value,
                ]);
            }
        });
    }
}
