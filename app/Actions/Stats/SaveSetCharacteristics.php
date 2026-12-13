<?php

namespace App\Actions\Stats;

use App\Domain\Stats\CharacteristicInput;
use App\Domain\Stats\Events\EquipmentSetChanged;
use App\Domain\Stats\Exceptions\UnknownStat;
use App\Domain\Stats\Ports\SetCharacteristicRepository;
use App\Domain\Stats\StatCatalog;
use App\Models\EquipmentSet;

class SaveSetCharacteristics
{
    public const MAX_ABS_VALUE = 9999;

    public function __construct(private readonly SetCharacteristicRepository $characteristics) {}

    /**
     * Replaces every typed point of the set. A stat/source pair appears once (last value wins); zeros are dropped.
     *
     * @param  list<CharacteristicInput>  $inputs
     *
     * @throws UnknownStat
     */
    public function handle(EquipmentSet $set, array $inputs): void
    {
        $unique = [];

        foreach ($inputs as $input) {
            if (! StatCatalog::isAggregable($input->stat)) {
                throw UnknownStat::forStat($input->stat);
            }

            $value = max(-self::MAX_ABS_VALUE, min(self::MAX_ABS_VALUE, $input->value));

            if ($value !== 0) {
                $unique[$input->stat.'|'.$input->source->value] = new CharacteristicInput($input->stat, $input->source, $value);
            }
        }

        $this->characteristics->replaceForSet($set, array_values($unique));

        event(new EquipmentSetChanged($set->id, 'characteristics'));
    }
}
