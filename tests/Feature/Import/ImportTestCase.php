<?php

namespace Tests\Feature\Import;

use App\Actions\Import\PreviewStuffImport;
use App\Models\BreedClass;
use App\Models\Character;
use App\Models\Server;
use App\Models\User;
use Database\Seeders\ReferenceDataSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

abstract class ImportTestCase extends TestCase
{
    use RefreshDatabase;

    protected User $user;

    protected Character $character;

    protected function setUp(): void
    {
        parent::setUp();

        $this->seed(ReferenceDataSeeder::class);
        $this->user = User::factory()->create();
        $this->character = Character::factory()->for($this->user)->create([
            'breed_class_id' => BreedClass::query()->first()->id,
            'server_id' => Server::query()->first()->id,
        ]);
    }

    protected function fixture(): string
    {
        return (string) file_get_contents(base_path('tests/Fixtures/import/dofus-stuf.csv'));
    }

    /**
     * The body the frontend posts to confirm the import, built from a preview of $content.
     *
     * @return array{set_name: string, lines: list<array<string, mixed>>}
     */
    protected function confirmedPayload(string $content, string $setName = 'Stuff 80'): array
    {
        $preview = app(PreviewStuffImport::class)->handle($this->character, $content);

        return [
            'set_name' => $setName,
            'lines' => array_values(array_map(fn ($line) => [
                'slot_slug' => $line->slotSlug,
                'position' => $line->position,
                'name' => $line->name,
                'purchase_price' => $line->purchasePrice,
                'sale_price' => $line->salePrice,
                'status' => $line->status->value,
                'catalog_item_id' => $line->catalogItemId,
                'source_label' => $line->sourceLabel,
            ], $preview->lines)),
        ];
    }
}
