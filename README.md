# Legacy refactor — OrderManager

Refactor of `legacy.php`'s `OrderManager` into clean, type-safe, bug-free PHP 8.4.
Behavior is preserved (find/create customer, resolve products, compute total, persist
order, send a confirmation), but the bugs are fixed and the code is restructured with
typed DTOs, constructor injection, and repository interfaces.

The original file is kept unchanged as `legacy.php` for reference. A drop-in
compatibility bridge for the old API is provided in `compat/` (see below).

## Bugs fixed

| Legacy                                             | Fixed                                                     |
|----------------------------------------------------|-----------------------------------------------------------|
| `<?` short open tag                                | `<?php`                                                   |
| `$order['items'] = list()` (fatal / wrong)         | `[]`, typed `list<OrderLine>`                             |
| `float` money accumulation (`$price * $qty`)       | `Money` value object, integer minor units (cents)         |
| `stdClass` for products/customers                  | `final readonly` DTOs (`Product`, `Customer`)             |
| silent `continue` on a missing product             | `ProductNotFoundException` (fail loudly)                  |
| single-quoted email body (no `\n` / `$var` interp.)| `sprintf` with real interpolation                        |
| `fwrite(fopen(...))` resource leak                 | `file_put_contents(..., FILE_APPEND \| LOCK_EX)`          |
| `$customer->id = count($customers) + 1` collision  | UUID (RFC 4122 v4)                                        |
| hardcoded `new` dependencies                       | constructor injection (DI)                                |
| no types, no error handling on JSON reads          | `strict_types`, full typing, safe JSON-file reads         |

## Structure

```
src/
├── Application/            OrderManager, OrderRequest (input DTOs), MailerInterface
├── Domain/
│   ├── Model/              Money, Product, Customer, OrderLine, Order
│   ├── Repository/         Customer/Product/Order repository interfaces
│   ├── Exception/          ProductNotFoundException
│   └── Uuid.php
└── Infrastructure/
    ├── Persistence/        JsonCustomerRepository, JsonProductRepository,
    │                       JsonOrderRepository, JsonFile
    └── Mailer/             FileMailer (appends to emails.log, as the legacy did)

compat/
└── legacy-bridge.php       legacy-API bridge: global OrderManager/Customer/
                            Mailer/CustomerRepository delegating to src/ (see below)
```

## Run

```bash
composer install
vendor/bin/phpunit
vendor/bin/phpstan analyse --memory-limit=1G
```

## Usage

```php
use App\Application\OrderManager;
use App\Application\OrderRequest;
use App\Application\OrderRequestItem;
use App\OrderManagerFactory;

$manager = OrderManagerFactory::create(__DIR__ . '/data');

$order = $manager->processOrder(new OrderRequest(
    'jane@example.com',
    'Jane Doe',
    'Václavské náměstí 1, Praha',
    [
        new OrderRequestItem('SOAP-LAVENDER', 2),
        new OrderRequestItem('SALT-BATH', 1),
    ],
));

echo $order->total->format(), "\n"; // e.g. "327.00"
```

Prices are stored and computed in integer minor units (cents); the demo catalog in
`data/products.json` uses `"price": 8900` for 89.00.

## Compatibility bridge (legacy API)

`compat/legacy-bridge.php` keeps the original `legacy.php` public API alive as a
migration bridge: the same four global, un-namespaced classes (`OrderManager`,
`Customer`, `Mailer`, `CustomerRepository`) with the same method shapes, delegating
to the new implementation. Existing call sites migrate with a one-line change:

```php
// before
require 'legacy.php';
// after
require 'compat/legacy-bridge.php';

$manager = new OrderManager();       // still zero-arg (optional $dataDir override)
$ok = $manager->processOrder([
    'email'   => 'jane@example.com',
    'name'    => 'Jane Doe',
    'address' => 'Václavské náměstí 1, Praha',
    'items'   => [['sku' => 'SOAP-LAVENDER', 'quantity' => 2]],
]);                                   // still returns true
```

The bridge reads/writes the same JSON files relative to a data directory — the
default is `getcwd()`, exactly as `legacy.php` used the working directory; pass an
explicit directory to override (e.g. `new OrderManager(__DIR__ . '/data')`).

The bridge is deliberately **not** analysed at PHPStan level 9: it is intentionally
legacy-shaped (global, loosely typed) so it can be dropped in unchanged. Its symbols
are registered to PHPStan via the `scanFiles` entry in `phpstan.neon` (discovery
without analysis). It is **temporary scaffolding** — once every call site has
migrated to the new API, delete `compat/` and the `scanFiles` entry in `phpstan.neon`.

Behavioural differences the bridge does *not* paper over (these are the fixes):

| Legacy behaviour               | Bridge behaviour                                   |
|--------------------------------|----------------------------------------------------|
| unknown SKU silently skipped   | throws `ProductNotFoundException`                  |
| float prices (`"price": 89.0`) | integer minor units (`"price": 8900`)              |
| `count()+1` integer ids        | UUIDs                                              |
| no input validation            | empty email / empty items are rejected             |
