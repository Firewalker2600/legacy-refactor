<?php

declare(strict_types=1);

namespace App\Domain\Model;

/**
 * Money in integer minor units (cents). Avoids the float accumulation drift
 * that corrupted totals in the legacy code (`$price * $qty` on floats).
 */
final readonly class Money
{
    public function __construct(public int $minor)
    {
    }

    public function add(self $other): self
    {
        return new self($this->minor + $other->minor);
    }

    public function multiply(int $factor): self
    {
        return new self($this->minor * $factor);
    }

    public function format(): string
    {
        return number_format($this->minor / 100, 2, '.', '');
    }
}
