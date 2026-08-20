<?php

declare(strict_types=1);

namespace App\Application;

final readonly class OrderRequest
{
    /**
     * @param list<OrderRequestItem> $items
     */
    public function __construct(
        public string $email,
        public string $name,
        public string $address,
        public array $items,
    ) {
        if (trim($email) === '') {
            throw new \InvalidArgumentException('Email must not be empty');
        }

        if ($items === []) {
            throw new \InvalidArgumentException('Order must contain at least one item');
        }
    }
}
