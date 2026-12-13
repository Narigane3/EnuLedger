<?php

namespace App\Domain\Purchases;

use DateTimeImmutable;

/** An item currently for sale (listing price = theoretical value, tax already paid). */
final readonly class SaleWatch
{
    public function __construct(
        public int $setItemId,
        public string $name,
        public int $setId,
        public string $setName,
        public string $characterName,
        public int $salePrice,
        public int $taxPaid,
        public ?DateTimeImmutable $listedAt,
    ) {}

    public function netResale(): int
    {
        return $this->salePrice - $this->taxPaid;
    }
}
