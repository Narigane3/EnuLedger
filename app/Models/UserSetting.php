<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property float $hdv_tax_rate percent, e.g. 2.0
 */
#[Fillable(['user_id', 'hdv_tax_rate'])]
class UserSetting extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['hdv_tax_rate' => 'float'];
    }
}
