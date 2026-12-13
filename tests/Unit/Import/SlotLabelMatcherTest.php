<?php

namespace Tests\Unit\Import;

use App\Domain\Import\SlotLabelMatcher;
use PHPUnit\Framework\Attributes\DataProvider;
use PHPUnit\Framework\TestCase;

class SlotLabelMatcherTest extends TestCase
{
    /** @return array<string, array{string, string|null, int|null}> */
    public static function labels(): array
    {
        return [
            'exact' => ['Chapeau', 'hat', null],
            'lower case' => ['cape', 'cloak', null],
            'typo amulet' => ['Amullet', 'amulet', null],
            'typo pet' => ['Famillier', 'pet-mount', null],
            'plural weapon' => ['Armes', 'weapon', null],
            'second ring' => ['Anneau 2', 'ring', 2],
            'dofus number' => ['Dofus 6', 'dofus', 6],
            'accent' => ['Bottes', 'boots', null],
            'two words' => ['Familier / Monture', 'pet-mount', null],
            'unknown' => ['Machin', null, null],
            'empty' => ['', null, null],
        ];
    }

    #[DataProvider('labels')]
    public function test_labels_are_matched_to_slots(string $label, ?string $slug, ?int $position): void
    {
        $this->assertSame(['slug' => $slug, 'position' => $position], SlotLabelMatcher::match($label));
    }
}
