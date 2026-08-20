<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Model\Customer;
use App\Domain\Repository\CustomerRepositoryInterface;

final class InMemoryCustomerRepository implements CustomerRepositoryInterface
{
    /** @var array<string, Customer> */
    private array $customers = [];

    public function findByEmail(string $email): ?Customer
    {
        return $this->customers[$email] ?? null;
    }

    public function save(Customer $customer): void
    {
        $this->customers[$customer->email] = $customer;
    }
}
