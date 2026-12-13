<?php

namespace Tests\Unit\Characters;

use App\Actions\Characters\CreateCharacter;
use App\Actions\Characters\UpdateCharacter;
use App\Domain\Characters\CharacterData;
use App\Domain\Characters\Exceptions\CharacterNameAlreadyUsed;
use App\Models\Character;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CharacterActionsTest extends TestCase
{
    use RefreshDatabase;

    public function test_create_rejects_a_duplicate_name_on_the_same_server(): void
    {
        $user = User::factory()->create();
        $existing = Character::factory()->for($user)->create(['name' => 'Iopix']);

        $this->expectException(CharacterNameAlreadyUsed::class);

        app(CreateCharacter::class)->handle(
            $user,
            new CharacterData('iopix', $existing->breed_class_id, $existing->server_id),
        );
    }

    public function test_update_ignores_the_character_itself_but_rejects_a_sibling_name(): void
    {
        $user = User::factory()->create();
        $first = Character::factory()->for($user)->create(['name' => 'Iopix']);
        $second = Character::factory()->for($user)->create(['name' => 'Cra', 'server_id' => $first->server_id]);

        $updated = app(UpdateCharacter::class)->handle(
            $first,
            new CharacterData('Iopix', $first->breed_class_id, $first->server_id, 'note'),
        );
        $this->assertSame('note', $updated->notes);

        $this->expectException(CharacterNameAlreadyUsed::class);
        app(UpdateCharacter::class)->handle(
            $second,
            new CharacterData('Iopix', $second->breed_class_id, $second->server_id),
        );
    }
}
