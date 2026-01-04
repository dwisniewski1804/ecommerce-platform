<?php
declare(strict_types=1);

namespace App\Product\Domain;

use App\Shared\Domain\Money;
use Symfony\Component\Uid\Uuid;

/**
 * Product Domain Entity - Pure business logic, no framework dependencies
 */
class Product
{
    private string $id;
    private string $title;
    private Money $price;
    private \DateTimeImmutable $createdAt;
    private ?\DateTimeImmutable $updatedAt = null;

    public function __construct(string $title, Money $price)
    {
        $this->id = (string) Uuid::v4();
        $this->title = $title;
        $this->price = $price;
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getPrice(): Money
    {
        return $this->price;
    }

    public function setPrice(Money $price): void
    {
        $this->price = $price;
        $this->updatedAt = new \DateTimeImmutable();
    }

    /**
     * @deprecated Use getPrice() instead
     */
    public function getPriceCents(): int
    {
        return $this->price->getCents();
    }

    /**
     * @deprecated Use setPrice() instead
     */
    public function setPriceCents(int $priceCents): void
    {
        $this->price = Money::fromCents($priceCents);
        $this->updatedAt = new \DateTimeImmutable();
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }
}

