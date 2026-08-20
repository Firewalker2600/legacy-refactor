<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Model\Order;
use App\Domain\Repository\OrderRepositoryInterface;

final class InMemoryOrderRepository implements OrderRepositoryInterface
{
    /** @var list<Order> */
    private array $orders = [];

    public function save(Order $order): void
    {
        $this->orders[] = $order;
    }

    /** @return list<Order> */
    public function all(): array
    {
        return $this->orders;
    }
}
