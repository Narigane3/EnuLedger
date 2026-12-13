<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $game_set_id
 * @property int $pieces
 * @property int $stat_ankama_id
 * @property string $stat_name
 * @property int $int_minimum
 * @property int $int_maximum
 * @property int $value
 * @property string $formatted
 */
#[Fillable(['game_set_id', 'pieces', 'stat_ankama_id', 'stat_name', 'int_minimum', 'int_maximum', 'value', 'formatted'])]
class GameSetBonus extends Model
{
    public $timestamps = false;
}
