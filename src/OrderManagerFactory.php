<?php

declare(strict_types=1);

namespace App;

use App\Application\OrderManager;
use App\Infrastructure\Mailer\FileMailer;
use App\Infrastructure\Persistence\JsonCustomerRepository;
use App\Infrastructure\Persistence\JsonOrderRepository;
use App\Infrastructure\Persistence\JsonProductRepository;

final class OrderManagerFactory
{
    public static function create(string $dataDir): OrderManager
    {
        return new OrderManager(
            new JsonCustomerRepository($dataDir . '/customers.json'),
            new JsonProductRepository($dataDir . '/products.json'),
            new JsonOrderRepository($dataDir . '/orders.json'),
            new FileMailer($dataDir . '/emails.log'),
        );
    }
}
