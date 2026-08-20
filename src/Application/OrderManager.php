<?php

declare(strict_types=1);

namespace App\Application;

use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Model\Customer;
use App\Domain\Model\Money;
use App\Domain\Model\Order;
use App\Domain\Model\OrderLine;
use App\Domain\Repository\CustomerRepositoryInterface;
use App\Domain\Repository\OrderRepositoryInterface;
use App\Domain\Repository\ProductRepositoryInterface;
use App\Domain\Uuid;

final readonly class OrderManager
{
    public function __construct(
        private CustomerRepositoryInterface $customers,
        private ProductRepositoryInterface $products,
        private OrderRepositoryInterface $orders,
        private MailerInterface $mailer,
    ) {
    }

    public function processOrder(OrderRequest $request): Order
    {
        $customer = $this->customers->findByEmail($request->email);
        if ($customer === null) {
            $customer = new Customer(Uuid::v4(), $request->name, $request->email, $request->address);
            $this->customers->save($customer);
        }

        $lines = [];
        $total = new Money(0);
        foreach ($request->items as $item) {
            $product = $this->products->findBySku($item->sku);
            if ($product === null) {
                throw new ProductNotFoundException($item->sku);
            }

            $lines[] = new OrderLine($product->sku, $product->price, $item->quantity);
            $total = $total->add($product->price->multiply($item->quantity));
        }

        $order = new Order($customer->id, $lines, $total, new \DateTimeImmutable());
        $this->orders->save($order);

        $this->mailer->send(
            $customer->email,
            'Order confirmation',
            sprintf(
                "Thank you for your order!\n\nTotal: %s\n\nWe will deliver to: %s",
                $total->format(),
                $customer->address,
            ),
        );

        return $order;
    }
}
