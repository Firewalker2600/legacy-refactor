<?php

declare(strict_types=1);

/**
 * Legacy compatibility bridge.
 *
 * Mirrors the public API of the original `legacy.php` — the same four global,
 * un-namespaced classes with the same method shapes — and delegates to the new
 * namespaced implementation under `src/`.
 *
 * Migration is a one-line change at the call site:
 *
 *     // before
 *     require 'legacy.php';
 *     // after
 *     require 'compat/legacy-bridge.php';
 *
 * Everything else keeps working untouched.
 *
 * NOT PART OF THE CLEAN DESIGN
 * These global classes are temporary scaffolding. The real API is
 * `App\Application\OrderManager` (constructed via `App\OrderManagerFactory`)
 * and the `App\Domain` value objects. Delete this directory once every call
 * site has been migrated to the new API.
 *
 * INTENTIONAL BEHAVIOUR DIFFERENCES vs legacy.php (the bug fixes):
 *   - an unknown SKU throws ProductNotFoundException instead of being skipped
 *   - money is integer minor units (cents), not floats
 *   - customer/order ids are UUIDs, not count()+1 integers
 *   - input is validated (empty email / empty items are rejected)
 *   - files are read/written relative to a data directory (default: getcwd())
 */

require_once __DIR__ . '/../vendor/autoload.php';

use App\Application\OrderManager as NewOrderManager;
use App\Application\OrderRequest;
use App\Application\OrderRequestItem;
use App\Domain\Model\Customer as NewCustomer;
use App\Domain\Uuid;
use App\Infrastructure\Mailer\FileMailer;
use App\Infrastructure\Persistence\JsonCustomerRepository;
use App\OrderManagerFactory;

/**
 * Legacy-shaped customer object (public properties, no constructor).
 *
 * @deprecated Use App\Domain\Model\Customer.
 */
class Customer
{
    /** @var mixed */
    public $id;

    /** @var mixed */
    public $name;

    /** @var mixed */
    public $email;

    /** @var mixed */
    public $address;
}

/**
 * Legacy-shaped mailer (appends to emails.log).
 *
 * @deprecated Use App\Application\MailerInterface / App\Infrastructure\Mailer\FileMailer.
 */
class Mailer
{
    private FileMailer $inner;

    public function __construct($dataDir = null)
    {
        $this->inner = new FileMailer(self::dataDir($dataDir) . '/emails.log');
    }

    public function send($to, $subject, $message)
    {
        $this->inner->send((string) $to, (string) $subject, (string) $message);
    }

    private static function dataDir($dataDir): string
    {
        return (string) ($dataDir ?: (getcwd() ?: '.'));
    }
}

/**
 * Legacy-shaped customer repository.
 *
 * @deprecated Use App\Domain\Repository\CustomerRepositoryInterface.
 */
class CustomerRepository
{
    private JsonCustomerRepository $inner;

    public function __construct($dataDir = null)
    {
        $this->inner = new JsonCustomerRepository(self::dataDir($dataDir) . '/customers.json');
    }

    public function findByEmail($email)
    {
        $customer = $this->inner->findByEmail((string) $email);
        if ($customer === null) {
            return null;
        }

        $legacy = new Customer();
        $legacy->id = $customer->id;
        $legacy->name = $customer->name;
        $legacy->email = $customer->email;
        $legacy->address = $customer->address;

        return $legacy;
    }

    public function save($customer)
    {
        if (empty($customer->id)) {
            $customer->id = Uuid::v4();
        }

        $this->inner->save(new NewCustomer(
            (string) $customer->id,
            (string) $customer->name,
            (string) $customer->email,
            (string) $customer->address,
        ));
    }

    private static function dataDir($dataDir): string
    {
        return (string) ($dataDir ?: (getcwd() ?: '.'));
    }
}

/**
 * Legacy-shaped order manager — the entry point.
 *
 * @deprecated Use App\Application\OrderManager via App\OrderManagerFactory::create().
 */
class OrderManager
{
    private NewOrderManager $inner;

    public function __construct($dataDir = null)
    {
        $this->inner = OrderManagerFactory::create(self::dataDir($dataDir));
    }

    public function processOrder($orderData)
    {
        $items = array_map(
            static function (array $item) {
                return new OrderRequestItem((string) $item['sku'], (int) $item['quantity']);
            },
            $orderData['items'],
        );

        $this->inner->processOrder(new OrderRequest(
            (string) $orderData['email'],
            (string) $orderData['name'],
            (string) $orderData['address'],
            $items,
        ));

        return true;
    }

    private static function dataDir($dataDir): string
    {
        return (string) ($dataDir ?: (getcwd() ?: '.'));
    }
}
