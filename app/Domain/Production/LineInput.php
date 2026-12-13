<?php

namespace App\Domain\Production;

/** One ingredient line of a plan, as the calculator sees it. */
final readonly class LineInput
{
    public function __construct(
        public int $id,
        public string $key,
        public string $name,
        public int $quantityPerUnit,
        public PriceSource $priceSource = PriceSource::Last,
        public SupplyMode $supplyMode = SupplyMode::Buy,
        public int $harvestedShare = 0,
        public ?int $manualUnitPrice = null,
        public bool $craftIntermediate = false,
    ) {}
}
