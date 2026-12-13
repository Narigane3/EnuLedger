<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;

/**
 * @property int $id
 * @property int $user_id
 * @property float $hdv_tax_rate percent, e.g. 2.0
 * @property int $profit_green_percent
 * @property int $profit_amber_percent
 * @property int $price_stale_days
 */
#[Fillable(['user_id', 'hdv_tax_rate', 'profit_green_percent', 'profit_amber_percent', 'price_stale_days'])]
class UserSetting extends Model
{
    /** @return array<string, string> */
    protected function casts(): array
    {
        return ['hdv_tax_rate' => 'float'];
    }
}
