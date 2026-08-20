<?php

declare(strict_types=1);

namespace App\Domain\Model;

final readonly class OrderLine
{
    public function __construct(
        public string $sku,
        public Money $price,
        public int $quantity,
    ) {
    }

    public function total(): Money
    {
        return $this->price->multiply($this->quantity);
    }
}
