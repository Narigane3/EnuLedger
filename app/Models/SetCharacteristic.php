<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Points typed by the user for one set: base points, scrolls, manual bonuses.
 *
 * @property int $id
 * @property int $equipment_set_id
 * @property string $stat
 * @property string $source base|scroll|manual
 * @property int $value
 */
#[Fillable(['equipment_set_id', 'stat', 'source', 'value'])]
class SetCharacteristic extends Model
{
    //
}
