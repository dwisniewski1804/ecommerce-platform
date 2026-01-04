<?php
declare(strict_types=1);

namespace App\Product\Infrastructure\Persistence\Doctrine;

use Doctrine\ORM\Mapping as ORM;

/**
 * Doctrine Entity - Adapter for Product Domain Entity
 * Maps database structure to domain entity
 */
#[ORM\Entity]
#[ORM\Table(name: 'products')]
#[ORM\UniqueConstraint(name: 'unique_title', columns: ['title'])]
class ProductEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36, unique: true)]
    private string $id;

    #[ORM\Column(type: 'string', length: 255, unique: true)]
    private string $title;

    #[ORM\Column(type: 'integer', name: 'price_cents')]
    private int $priceCents;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    #[ORM\Column(type: 'datetime_immutable', name: 'updated_at', nullable: true)]
    private ?\DateTimeImmutable $updatedAt = null;

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getTitle(): string
    {
        return $this->title;
    }

    public function setTitle(string $title): void
    {
        $this->title = $title;
    }

    public function getPriceCents(): int
    {
        return $this->priceCents;
    }

    public function setPriceCents(int $priceCents): void
    {
        $this->priceCents = $priceCents;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }

    public function getUpdatedAt(): ?\DateTimeImmutable
    {
        return $this->updatedAt;
    }

    public function setUpdatedAt(?\DateTimeImmutable $updatedAt): void
    {
        $this->updatedAt = $updatedAt;
    }

    /**
     * Convert to Domain Entity
     */
    public function toDomain(): \App\Product\Domain\Product
    {
        $price = \App\Shared\Domain\Money::fromCents($this->priceCents);
        $product = new \App\Product\Domain\Product($this->title, $price);
        // Use reflection to set private id and dates
        $reflection = new \ReflectionClass($product);
        
        $idProperty = $reflection->getProperty('id');
        $idProperty->setAccessible(true);
        $idProperty->setValue($product, $this->id);
        
        $createdAtProperty = $reflection->getProperty('createdAt');
        $createdAtProperty->setAccessible(true);
        $createdAtProperty->setValue($product, $this->createdAt);
        
        if ($this->updatedAt) {
            $updatedAtProperty = $reflection->getProperty('updatedAt');
            $updatedAtProperty->setAccessible(true);
            $updatedAtProperty->setValue($product, $this->updatedAt);
        }
        
        return $product;
    }

    /**
     * Create from Domain Entity
     */
    public static function fromDomain(\App\Product\Domain\Product $product): self
    {
        $entity = new self();
        $entity->id = $product->getId();
        $entity->title = $product->getTitle();
        $entity->priceCents = $product->getPrice()->getCents();
        $entity->createdAt = $product->getCreatedAt();
        $entity->updatedAt = $product->getUpdatedAt();
        return $entity;
    }
}

