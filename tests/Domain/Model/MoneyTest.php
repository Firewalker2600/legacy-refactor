<?php

declare(strict_types=1);

namespace App\Tests\Domain\Model;

use App\Domain\Model\Money;
use PHPUnit\Framework\Attributes\Test;
use PHPUnit\Framework\TestCase;

final class MoneyTest extends TestCase
{
    #[Test]
    public function addsTwoAmounts(): void
    {
        self::assertSame(3000, (new Money(1000))->add(new Money(2000))->minor);
    }

    #[Test]
    public function multipliesByAQuantity(): void
    {
        self::assertSame(4450, (new Money(890))->multiply(5)->minor);
    }

    #[Test]
    public function formatsToTwoDecimals(): void
    {
        self::assertSame('178.00', (new Money(17800))->format());
        self::assertSame('0.10', (new Money(10))->format());
    }
}
