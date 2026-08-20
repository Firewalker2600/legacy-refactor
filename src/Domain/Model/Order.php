<?php

declare(strict_types=1);

namespace App\Domain\Model;

final readonly class Order
{
    /**
     * @param list<OrderLine> $items
     */
    public function __construct(
        public string $customerId,
        public array $items,
        public Money $total,
        public \DateTimeImmutable $createdAt,
    ) {
    }
}
