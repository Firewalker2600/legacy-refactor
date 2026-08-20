<?php

declare(strict_types=1);

namespace App\Tests\Application;

use App\Application\OrderManager;
use App\Application\OrderRequest;
use App\Application\OrderRequestItem;
use App\Domain\Exception\ProductNotFoundException;
use App\Domain\Model\Customer;
use App\Domain\Model\Money;
use App\Domain\Model\Product;
use App\Tests\Support\FakeMailer;
use App\Tests\Support\InMemoryCustomerRepository;
use App\Tests\Support\InMemoryOrderRepository;
use App\Tests\Support\InMemoryProductRepository;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class OrderManagerTest extends TestCase
{
    private OrderManager $manager;
    private InMemoryCustomerRepository $customers;
    private InMemoryOrderRepository $orders;
    private FakeMailer $mailer;

    protected function setUp(): void
    {
        $this->customers = new InMemoryCustomerRepository();
        $this->orders = new InMemoryOrderRepository();
        $this->mailer = new FakeMailer();

        $products = new InMemoryProductRepository();
        $products->add(new Product('SOAP', new Money(8900)));
        $products->add(new Product('BATH', new Money(14900)));

        $this->manager = new OrderManager($this->customers, $products, $this->orders, $this->mailer);
    }

    #[Test]
    public function createsANewCustomerWhenTheEmailIsUnknown(): void
    {
        $order = $this->manager->processOrder($this->request('jane@example.com', ['SOAP' => 2]));

        $customer = $this->customers->findByEmail('jane@example.com');
        self::assertNotNull($customer);
        self::assertSame($customer->id, $order->customerId);
    }

    #[Test]
    public function reusesAnExistingCustomer(): void
    {
        $this->customers->save(new Customer('cust-1', 'Jane', 'jane@example.com', 'Prague'));

        $order = $this->manager->processOrder($this->request('jane@example.com', ['SOAP' => 1]));

        self::assertSame('cust-1', $order->customerId);
    }

    #[Test]
    public function computesTheTotalInMinorUnits(): void
    {
        $order = $this->manager->processOrder(new OrderRequest(
            'jane@example.com',
            'Jane',
            'Prague',
            [new OrderRequestItem('SOAP', 2), new OrderRequestItem('BATH', 1)],
        ));

        self::assertSame(2 * 8900 + 14900, $order->total->minor);
        self::assertCount(2, $order->items);
    }

    #[Test]
    public function throwsWhenAProductDoesNotExist(): void
    {
        $this->expectException(ProductNotFoundException::class);
        $this->manager->processOrder($this->request('jane@example.com', ['UNKNOWN' => 1]));
    }

    #[Test]
    public function persistsTheOrderAndSendsAConfirmation(): void
    {
        $this->manager->processOrder($this->request('jane@example.com', ['SOAP' => 2]));

        self::assertCount(1, $this->orders->all());
        self::assertCount(1, $this->mailer->sent);
        self::assertSame('jane@example.com', $this->mailer->sent[0]['to']);
        self::assertSame('Order confirmation', $this->mailer->sent[0]['subject']);
    }

    #[Test]
    public function theEmailBodyInterpolatesTheTotalAndAddress(): void
    {
        $this->manager->processOrder(new OrderRequest(
            'jane@example.com',
            'Jane',
            'Prague 1',
            [new OrderRequestItem('SOAP', 2)],
        ));

        $message = $this->mailer->sent[0]['message'];
        self::assertStringContainsString('Total: 178.00', $message);
        self::assertStringContainsString('We will deliver to: Prague 1', $message);
    }

    /**
     * @param array<string, int> $items sku => quantity
     */
    private function request(string $email, array $items): OrderRequest
    {
        $orderItems = [];
        foreach ($items as $sku => $quantity) {
            $orderItems[] = new OrderRequestItem($sku, $quantity);
        }

        return new OrderRequest($email, 'Jane', 'Prague', $orderItems);
    }
}
