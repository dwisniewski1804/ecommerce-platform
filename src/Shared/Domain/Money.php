<?php
declare(strict_types=1);

namespace App\Shared\Domain;

/**
 * Money Value Object - Immutable representation of money in cents
 */
final readonly class Money
{
    public function __construct(
        private int $cents
    ) {
        if ($cents < 0) {
            throw new \InvalidArgumentException('Money amount cannot be negative');
        }
    }

    public function getCents(): int
    {
        return $this->cents;
    }

    public function add(Money $other): Money
    {
        return new Money($this->cents + $other->cents);
    }

    public function multiply(int $multiplier): Money
    {
        if ($multiplier < 0) {
            throw new \InvalidArgumentException('Multiplier cannot be negative');
        }
        return new Money($this->cents * $multiplier);
    }

    public function equals(Money $other): bool
    {
        return $this->cents === $other->cents;
    }

    public function isGreaterThan(Money $other): bool
    {
        return $this->cents > $other->cents;
    }

    public function isLessThan(Money $other): bool
    {
        return $this->cents < $other->cents;
    }

    public static function fromCents(int $cents): self
    {
        return new self($cents);
    }

    public static function zero(): self
    {
        return new self(0);
    }
}

