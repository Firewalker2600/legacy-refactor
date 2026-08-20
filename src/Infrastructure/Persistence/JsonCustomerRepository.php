<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Model\Customer;
use App\Domain\Repository\CustomerRepositoryInterface;

final readonly class JsonCustomerRepository implements CustomerRepositoryInterface
{
    public function __construct(private string $filePath)
    {
    }

    public function findByEmail(string $email): ?Customer
    {
        foreach (JsonFile::readArray($this->filePath) as $row) {
            if (($row['email'] ?? null) === $email) {
                return $this->hydrate($row);
            }
        }

        return null;
    }

    public function save(Customer $customer): void
    {
        $customers = JsonFile::readArray($this->filePath);
        $customers[] = [
            'id' => $customer->id,
            'name' => $customer->name,
            'email' => $customer->email,
            'address' => $customer->address,
        ];
        JsonFile::writeArray($this->filePath, $customers);
    }

    /**
     * @param array<string, mixed> $row
     */
    private function hydrate(array $row): Customer
    {
        return new Customer(
            Row::string($row, 'id'),
            Row::string($row, 'name'),
            Row::string($row, 'email'),
            Row::string($row, 'address'),
        );
    }
}
