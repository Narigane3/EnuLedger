<?php

namespace Tests\Feature\Characters;

use App\Models\BreedClass;
use App\Models\Server;
use App\Models\Slot;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ReferenceDataSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_seeder_is_idempotent_and_defines_slot_limits(): void
    {
        $this->seed(ReferenceDataSeeder::class);
        $counts = [BreedClass::count(), Server::count(), Slot::count()];

        $this->seed(ReferenceDataSeeder::class);

        $this->assertSame($counts, [BreedClass::count(), Server::count(), Slot::count()]);
        $this->assertSame(2, Slot::where('slug', 'ring')->value('max_per_set'));
        $this->assertSame(6, Slot::where('slug', 'dofus')->value('max_per_set'));
    }
}
