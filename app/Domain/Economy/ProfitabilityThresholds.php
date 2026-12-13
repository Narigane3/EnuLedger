<?php

namespace App\Domain\Economy;

/** Margin percentages (over the cost) from which an operation is profitable / borderline. */
final readonly class ProfitabilityThresholds
{
    public const DEFAULT_GREEN = 10;

    public const DEFAULT_AMBER = 0;

    public function __construct(
        public int $green = self::DEFAULT_GREEN,
        public int $amber = self::DEFAULT_AMBER,
    ) {}

    /**
     * Verdict of an operation from its margin percent over cost; when the percent is unknown (cost of zero),
     * the sign of the margin decides.
     */
    public function verdictFor(?float $marginPercent, int $margin): Verdict
    {
        if ($marginPercent === null) {
            return match (true) {
                $margin > 0 => Verdict::Profitable,
                $margin === 0 => Verdict::Borderline,
                default => Verdict::Loss,
            };
        }

        return match (true) {
            $marginPercent >= $this->green => Verdict::Profitable,
            $marginPercent >= $this->amber => Verdict::Borderline,
            default => Verdict::Loss,
        };
    }
}
