<?php

namespace Tests\Unit\Production;

use App\Domain\Production\ProfessionResolver;
use PHPUnit\Framework\TestCase;

class ProfessionResolverTest extends TestCase
{
    private function resolver(): ProfessionResolver
    {
        return new ProfessionResolver([
            'tailleur' => ['name' => 'Tailleur', 'types' => ['Chapeau', 'Cape']],
            'bijoutier' => ['name' => 'Bijoutier', 'types' => ['Anneau', 'Amulette']],
        ]);
    }

    public function test_a_type_resolves_to_its_profession(): void
    {
        $this->assertSame(['key' => 'tailleur', 'name' => 'Tailleur'], $this->resolver()->forType('Cape'));
    }

    public function test_unmapped_or_missing_types_fall_under_other(): void
    {
        $this->assertSame(['key' => 'other', 'name' => 'Autre'], $this->resolver()->forType('Dofus'));
        $this->assertSame(['key' => 'other', 'name' => 'Autre'], $this->resolver()->forType(null));
    }

    public function test_it_lists_professions_and_mapped_types(): void
    {
        $this->assertSame(['tailleur', 'bijoutier', 'other'], array_column($this->resolver()->all(), 'key'));
        $this->assertSame(['Chapeau', 'Cape', 'Anneau', 'Amulette'], $this->resolver()->mappedTypes());
        $this->assertSame(['Anneau', 'Amulette'], $this->resolver()->typesOf('bijoutier'));
        $this->assertSame([], $this->resolver()->typesOf('nope'));
        $this->assertTrue($this->resolver()->exists('other'));
        $this->assertFalse($this->resolver()->exists('nope'));
    }

    public function test_the_shipped_config_is_well_formed(): void
    {
        $resolver = new ProfessionResolver(require __DIR__.'/../../../config/professions.php');

        foreach ($resolver->all() as $profession) {
            $this->assertNotSame('', $profession['name']);
        }
        $this->assertSame('bijoutier', $resolver->forType('Anneau')['key']);
    }
}
