<?php

namespace App\Domain\Economy;

/** The economic settings of a user. */
final readonly class EconomySettings
{
    public function __construct(
        /** HDV tax in percent, e.g. 2.0 */
        public float $taxRate = HdvTax::DEFAULT_RATE,
        public ProfitabilityThresholds $thresholds = new ProfitabilityThresholds,
        /** A price observed more than this many days ago is "stale". */
        public int $staleDays = 14,
    ) {}
}
