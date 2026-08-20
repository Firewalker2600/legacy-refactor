<?php

declare(strict_types=1);

namespace App\Infrastructure\Persistence;

use App\Domain\Model\Money;
use App\Domain\Model\Product;
use App\Domain\Repository\ProductRepositoryInterface;

final readonly class JsonProductRepository implements ProductRepositoryInterface
{
    public function __construct(private string $filePath)
    {
    }

    public function findBySku(string $sku): ?Product
    {
        foreach (JsonFile::readArray($this->filePath) as $row) {
            $rowSku = Row::string($row, 'sku');
            if ($rowSku === $sku) {
                return new Product($rowSku, new Money(Row::int($row, 'price')));
            }
        }

        return null;
    }
}
