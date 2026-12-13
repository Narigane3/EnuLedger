<?php

namespace App\Domain\Import;

use Illuminate\Support\Str;

/**
 * Maps a free spreadsheet label ("Amullet", "cape", "Anneau 2", "Dofus 3", "Famillier") to a slot slug and position.
 */
final class SlotLabelMatcher
{
    /** Places per slot (mirrors slots.max_per_set of the reference data). */
    public const CAPACITY = [
        'hat' => 1, 'cloak' => 1, 'amulet' => 1, 'ring' => 2, 'belt' => 1,
        'boots' => 1, 'weapon' => 1, 'shield' => 1, 'pet-mount' => 1, 'dofus' => 6,
    ];

    /** Export labels, also accepted on import. */
    public const LABELS = [
        'hat' => 'Chapeau', 'cloak' => 'Cape', 'amulet' => 'Amulette', 'ring' => 'Anneau', 'belt' => 'Ceinture',
        'boots' => 'Bottes', 'weapon' => 'Arme', 'shield' => 'Bouclier', 'pet-mount' => 'Familier', 'dofus' => 'Dofus',
    ];

    /** @var array<string, string> normalized word => slug */
    private const ALIASES = [
        'chapeau' => 'hat', 'coiffe' => 'hat',
        'cape' => 'cloak',
        'amulette' => 'amulet', 'amulet' => 'amulet', 'collier' => 'amulet',
        'anneau' => 'ring', 'anneaux' => 'ring',
        'ceinture' => 'belt',
        'botte' => 'boots', 'bottes' => 'boots',
        'arme' => 'weapon', 'armes' => 'weapon',
        'bouclier' => 'shield',
        'familier' => 'pet-mount', 'monture' => 'pet-mount', 'dragodinde' => 'pet-mount', 'muldo' => 'pet-mount', 'volkorne' => 'pet-mount',
        'dofus' => 'dofus', 'trophee' => 'dofus', 'trophees' => 'dofus',
    ];

    /**
     * @return array{slug: string|null, position: int|null} position is null when the label carries no number
     */
    public static function match(string $label): array
    {
        $normalized = self::normalize($label);
        $position = null;

        if (preg_match('/^(.*?)\s*(\d+)$/', $normalized, $m) === 1 && $m[1] !== '') {
            $normalized = $m[1];
            $position = (int) $m[2];
        }

        $slug = self::slugFor($normalized);

        if ($slug === null) {
            // "Familier / Monture": try each word.
            foreach (preg_split('/\s+/', $normalized) ?: [] as $word) {
                $slug = self::slugFor($word);

                if ($slug !== null) {
                    break;
                }
            }
        }

        return ['slug' => $slug, 'position' => $slug === null ? null : $position];
    }

    public static function normalize(string $text): string
    {
        $ascii = Str::lower(Str::ascii($text));
        $clean = preg_replace('/[^a-z0-9]+/', ' ', $ascii) ?? '';

        return trim($clean);
    }

    private static function slugFor(string $word): ?string
    {
        if ($word === '') {
            return null;
        }

        if (isset(self::ALIASES[$word])) {
            return self::ALIASES[$word];
        }

        $best = null;
        $bestDistance = PHP_INT_MAX;
        $threshold = strlen($word) >= 6 ? 2 : 1;

        foreach (self::ALIASES as $alias => $slug) {
            $distance = levenshtein($word, $alias);

            if ($distance <= $threshold && $distance < $bestDistance) {
                $best = $slug;
                $bestDistance = $distance;
            }
        }

        return $best;
    }
}
