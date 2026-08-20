<?php

declare(strict_types=1);

namespace App\Application;

final readonly class OrderRequestItem
{
    public function __construct(
        public string $sku,
        public int $quantity,
    ) {
        if (trim($sku) === '') {
            throw new \InvalidArgumentException('SKU must not be empty');
        }

        if ($quantity < 1) {
            throw new \InvalidArgumentException('Quantity must be at least 1');
        }
    }
}
