<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * Equipment slot of an equipment set (reference data).
 *
 * @property int $id
 * @property string $name
 * @property string $slug
 * @property string $group
 * @property int $max_per_set
 * @property int $sort_order
 */
#[Fillable(['name', 'slug', 'group', 'max_per_set', 'sort_order'])]
class Slot extends Model
{
    //
}
