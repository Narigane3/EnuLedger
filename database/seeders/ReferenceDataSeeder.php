<?php

namespace Database\Seeders;

use App\Actions\Catalog\LinkCatalogSlots;
use App\Models\BreedClass;
use App\Models\Server;
use App\Models\Slot;
use Illuminate\Database\Seeder;

/**
 * Reference data (classes, servers, equipment slots). Idempotent: safe to re-run.
 *
 * The class and server lists must be checked against the live game before release;
 * administrators will be able to maintain them in lot L8.
 */
class ReferenceDataSeeder extends Seeder
{
    /** @var list<string> */
    private const CLASSES = [
        'Féca', 'Osamodas', 'Enutrof', 'Sram', 'Xélor', 'Ecaflip', 'Eniripsa', 'Iop', 'Crâ', 'Sadida',
        'Sacrieur', 'Pandawa', 'Roublard', 'Zobal', 'Steamer', 'Eliotrope', 'Huppermage', 'Ouginak', 'Forgelance', 'Bellaphone',
    ];

    /** @var list<string> */
    private const SERVERS = [
        'Brial', 'Dakal', 'Draconiros', 'Hell Mina', 'Imagiro', 'Kourial', 'Mikhal',
        'Orukam', 'Rafal', 'Salar', 'Tal Kasha', 'Tylezia', 'Ilyzaelle', 'Rushu', 'Ombre',
    ];

    /** @var list<array{name: string, slug: string, group: string, max: int}> */
    private const SLOTS = [
        ['name' => 'Chapeau', 'slug' => 'hat', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Cape', 'slug' => 'cloak', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Amulette', 'slug' => 'amulet', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Anneau', 'slug' => 'ring', 'group' => 'equipment', 'max' => 2],
        ['name' => 'Ceinture', 'slug' => 'belt', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Bottes', 'slug' => 'boots', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Arme', 'slug' => 'weapon', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Bouclier', 'slug' => 'shield', 'group' => 'equipment', 'max' => 1],
        ['name' => 'Familier / Monture', 'slug' => 'pet-mount', 'group' => 'companion', 'max' => 1],
        ['name' => 'Dofus & Trophées', 'slug' => 'dofus', 'group' => 'dofus', 'max' => 6],
    ];

    public function run(): void
    {
        foreach (self::CLASSES as $name) {
            BreedClass::updateOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name]);
        }

        foreach (self::SERVERS as $name) {
            Server::updateOrCreate(['slug' => str($name)->slug()->toString()], ['name' => $name]);
        }

        foreach (self::SLOTS as $order => $slot) {
            Slot::updateOrCreate(['slug' => $slot['slug']], [
                'name' => $slot['name'],
                'group' => $slot['group'],
                'max_per_set' => $slot['max'],
                'sort_order' => $order,
            ]);
        }

        // A catalogue synced before the slots existed has no slot on its items: repair it.
        app(LinkCatalogSlots::class)->handle();
    }
}
