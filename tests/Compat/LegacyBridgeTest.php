<?php

declare(strict_types=1);

namespace App\Tests\Compat;

use App\Domain\Exception\ProductNotFoundException;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

require_once __DIR__ . '/../../compat/legacy-bridge.php';

final class LegacyBridgeTest extends TestCase
{
    private string $dir;

    protected function setUp(): void
    {
        $this->dir = sys_get_temp_dir() . '/legacy-bridge-' . bin2hex(random_bytes(8));
        mkdir($this->dir, 0777, true);
        copy(__DIR__ . '/../../data/products.json', $this->dir . '/products.json');
    }

    protected function tearDown(): void
    {
        foreach (['products.json', 'customers.json', 'orders.json', 'emails.log'] as $file) {
            $path = $this->dir . '/' . $file;
            if (is_file($path)) {
                unlink($path);
            }
        }

        rmdir($this->dir);
    }

    #[Test]
    public function aLegacyCallSiteKeepsWorkingThroughTheBridge(): void
    {
        $manager = new \OrderManager($this->dir);

        $ok = $manager->processOrder([
            'email' => 'bridge@example.com',
            'name' => 'Bridge Tester',
            'address' => 'Brno',
            'items' => [
                ['sku' => 'SOAP-LAVENDER', 'quantity' => 2],
                ['sku' => 'SALT-BATH', 'quantity' => 1],
            ],
        ]);

        self::assertTrue($ok);

        $orders = file($this->dir . '/orders.json', FILE_IGNORE_NEW_LINES);
        self::assertIsArray($orders);
        self::assertCount(1, $orders);

        /** @var array<string, mixed> $order */
        $order = json_decode($orders[0], true);
        self::assertSame(2 * 8900 + 14900, $order['total']);

        $customersRaw = file_get_contents($this->dir . '/customers.json');
        self::assertIsString($customersRaw);

        /** @var array<int, array<string, mixed>> $customers */
        $customers = json_decode($customersRaw, true);
        self::assertCount(1, $customers);
        self::assertSame('bridge@example.com', $customers[0]['email']);
        self::assertNotSame('', $customers[0]['id']);

        $log = file_get_contents($this->dir . '/emails.log');
        self::assertIsString($log);
        self::assertStringContainsString('Total: 327.00', $log);
        self::assertStringContainsString('We will deliver to: Brno', $log);
    }

    #[Test]
    public function anUnknownSkuThrowsInsteadOfBeingSilentlySkipped(): void
    {
        $manager = new \OrderManager($this->dir);

        $this->expectException(ProductNotFoundException::class);

        $manager->processOrder([
            'email' => 'bridge@example.com',
            'name' => 'Bridge Tester',
            'address' => 'Brno',
            'items' => [['sku' => 'DOES-NOT-EXIST', 'quantity' => 1]],
        ]);
    }

    #[Test]
    public function theCustomerAndMailerBridgesWorkDirectly(): void
    {
        $customers = new \CustomerRepository($this->dir);
        $customer = new \Customer();
        $customer->name = 'Direct User';
        $customer->email = 'direct@example.com';
        $customer->address = 'Olomouc';

        $customers->save($customer);

        self::assertNotSame('', $customer->id);

        $found = $customers->findByEmail('direct@example.com');
        self::assertNotNull($found);
        self::assertSame('Direct User', $found->name);
        self::assertSame($customer->id, $found->id);

        $mailer = new \Mailer($this->dir);
        $mailer->send('direct@example.com', 'Subject line', "Hello\nBody");

        $log = file_get_contents($this->dir . '/emails.log');
        self::assertIsString($log);
        self::assertStringContainsString('Subject line', $log);
        self::assertStringContainsString('Hello', $log);
    }
}
