<?php

namespace Tests\Unit\Stats;

use App\Domain\Stats\StatCatalog;
use PHPUnit\Framework\TestCase;

class StatCatalogTest extends TestCase
{
    public function test_known_stats_have_their_group(): void
    {
        $this->assertSame('characteristics', StatCatalog::group('Agilité'));
        $this->assertSame('combat', StatCatalog::group('PA'));
        $this->assertSame('combat', StatCatalog::group('% Critique'));
        $this->assertSame('damage', StatCatalog::group('Dommage Feu'));
        $this->assertSame('damage', StatCatalog::group("% Dommages d'armes"));
        $this->assertSame('resistance', StatCatalog::group('% Résistance mêlée'));
        $this->assertSame('resistance', StatCatalog::group('Résistance Poussée'));
    }

    public function test_text_and_weapon_effects_are_not_aggregable(): void
    {
        foreach (['Échangeable :', '-special spell-', 'dommages Neutre', 'vol Eau', 'Lié au personnage', 'Titre :', ': - PA', 'Fertile'] as $stat) {
            $this->assertFalse(StatCatalog::isAggregable($stat), $stat);
            $this->assertNull(StatCatalog::group($stat));
        }
    }

    public function test_groups_have_a_display_order(): void
    {
        $this->assertSame(['characteristics', 'combat', 'damage', 'resistance'], StatCatalog::groups());
        $this->assertLessThan(StatCatalog::groupOrder('combat'), StatCatalog::groupOrder('characteristics'));
        $this->assertLessThan(StatCatalog::groupOrder('resistance'), StatCatalog::groupOrder('damage'));
    }

    public function test_stats_can_be_listed_by_group(): void
    {
        $this->assertCount(6, StatCatalog::stats('characteristics'));
        $this->assertContains('Prospection', StatCatalog::stats('combat'));
        $this->assertGreaterThan(40, count(StatCatalog::stats()));
    }
}
