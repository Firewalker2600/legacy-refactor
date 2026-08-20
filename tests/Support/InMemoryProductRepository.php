<?php

declare(strict_types=1);

namespace App\Tests\Support;

use App\Domain\Model\Product;
use App\Domain\Repository\ProductRepositoryInterface;

final class InMemoryProductRepository implements ProductRepositoryInterface
{
    /** @var array<string, Product> */
    private array $products = [];

    public function add(Product $product): void
    {
        $this->products[$product->sku] = $product;
    }

    public function findBySku(string $sku): ?Product
    {
        return $this->products[$sku] ?? null;
    }
}
