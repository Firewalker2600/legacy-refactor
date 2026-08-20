<?php

declare(strict_types=1);

namespace App\Domain\Model;

final readonly class Customer
{
    public function __construct(
        public string $id,
        public string $name,
        public string $email,
        public string $address,
    ) {
    }
}
