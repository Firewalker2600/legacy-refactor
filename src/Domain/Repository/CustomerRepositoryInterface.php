<?php

declare(strict_types=1);

namespace App\Domain\Repository;

use App\Domain\Model\Customer;

interface CustomerRepositoryInterface
{
    public function findByEmail(string $email): ?Customer;

    public function save(Customer $customer): void;
}
