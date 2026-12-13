<?php

namespace Database\Seeders;

use Illuminate\Database\Seeder;
use Spatie\Permission\Models\Role;

/** Idempotent: safe to re-run. `admin` manages users and reference data, `player` is the default. */
class RolesSeeder extends Seeder
{
    public const ROLES = ['admin', 'player'];

    public function run(): void
    {
        foreach (self::ROLES as $role) {
            Role::findOrCreate($role, 'web');
        }
    }
}
