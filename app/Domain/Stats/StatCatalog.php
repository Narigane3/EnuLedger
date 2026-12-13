<?php

namespace App\Domain\Stats;

/**
 * Whitelist of the stats that are added up in the totals, with their display group.
 * Names are the exact French names returned by the game API. Everything else (text effects such as
 * "Échangeable :", "-special spell-", weapon lines such as "dommages Neutre", "vol Eau", spell tweaks)
 * is deliberately not aggregated.
 */
final class StatCatalog
{
    public const GROUP_CHARACTERISTICS = 'characteristics';

    public const GROUP_COMBAT = 'combat';

    public const GROUP_DAMAGE = 'damage';

    public const GROUP_RESISTANCE = 'resistance';

    /** Display order of the groups. */
    private const GROUP_ORDER = [
        self::GROUP_CHARACTERISTICS,
        self::GROUP_COMBAT,
        self::GROUP_DAMAGE,
        self::GROUP_RESISTANCE,
    ];

    /** @var array<string, list<string>> */
    private const STATS = [
        self::GROUP_CHARACTERISTICS => [
            'Vitalité', 'Sagesse', 'Force', 'Intelligence', 'Chance', 'Agilité',
        ],
        self::GROUP_COMBAT => [
            'PA', 'PM', 'Portée', 'Invocation', 'Initiative', 'Prospection', 'Puissance', 'Soin', 'Pod',
            '% Critique', 'Tacle', 'Fuite', 'Esquive PA', 'Esquive PM', 'Retrait PA', 'Retrait PM',
        ],
        self::GROUP_DAMAGE => [
            'Dommage', 'Dommage Neutre', 'Dommage Terre', 'Dommage Feu', 'Dommage Eau', 'Dommage Air',
            'Dommage Poussée', 'Dommage Critique', 'Dommages Renvoyés', 'Puissance Pièges', 'Dommage Pièges',
            "% Dommages d'armes", '% Dommages distance', '% Dommages mêlée', '% Dommages aux sorts',
        ],
        self::GROUP_RESISTANCE => [
            '% Résistance Neutre', '% Résistance Terre', '% Résistance Feu', '% Résistance Eau', '% Résistance Air',
            '% Résistance distance', '% Résistance mêlée',
            'Résistance Neutre', 'Résistance Terre', 'Résistance Feu', 'Résistance Eau', 'Résistance Air',
            'Résistance Critiques', 'Résistance Poussée',
        ],
    ];

    /** @var array<string, string>|null stat => group */
    private static ?array $index = null;

    public static function isAggregable(string $stat): bool
    {
        return self::group($stat) !== null;
    }

    public static function group(string $stat): ?string
    {
        return self::index()[$stat] ?? null;
    }

    /** @return list<string> groups in display order */
    public static function groups(): array
    {
        return self::GROUP_ORDER;
    }

    public static function groupOrder(string $group): int
    {
        $position = array_search($group, self::GROUP_ORDER, true);

        return $position === false ? count(self::GROUP_ORDER) : $position;
    }

    /** @return list<string> */
    public static function stats(?string $group = null): array
    {
        if ($group !== null) {
            return self::STATS[$group] ?? [];
        }

        return array_merge(...array_values(self::STATS));
    }

    /** @return array<string, string> */
    private static function index(): array
    {
        if (self::$index === null) {
            self::$index = [];
            foreach (self::STATS as $group => $stats) {
                foreach ($stats as $stat) {
                    self::$index[$stat] = $group;
                }
            }
        }

        return self::$index;
    }
}
