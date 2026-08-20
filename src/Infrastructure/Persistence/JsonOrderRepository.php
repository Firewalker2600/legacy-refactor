<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Model\Order;
use App\Domain\Model\OrderLine;
use App\Domain\Repository\OrderRepositoryInterface;

final readonly class JsonOrderRepository implements OrderRepositoryInterface
{
    public function __construct(private string $filePath)
    {
    }

    public function save(Order $order): void
    {
        $line = json_encode([
            'customer_id' => $order->customerId,
            'items' => array_map(
                static fn (OrderLine $item): array => [
                    'sku' => $item->sku,
                    'price' => $item->price->minor,
                    'quantity' => $item->quantity,
                    'total' => $item->total()->minor,
                ],
                $order->items,
            ),
            'total' => $order->total->minor,
            'created_at' => $order->createdAt->format('Y-m-d H:i:s'),
        ], JSON_THROW_ON_ERROR | JSON_UNESCAPED_SLASHES);

        file_put_contents($this->filePath, $line . "\n", FILE_APPEND | LOCK_EX);
    }
}
