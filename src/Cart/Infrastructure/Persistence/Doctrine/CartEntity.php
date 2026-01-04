<?php
declare(strict_types=1);

namespace App\Cart\Infrastructure\Persistence\Doctrine;

use Doctrine\ORM\Mapping as ORM;

/**
 * Doctrine Entity - Adapter for Cart Domain Entity
 */
#[ORM\Entity]
#[ORM\Table(name: 'carts')]
class CartEntity
{
    #[ORM\Id]
    #[ORM\Column(type: 'string', length: 36, unique: true)]
    private string $id;

    #[ORM\Column(type: 'datetime_immutable', name: 'created_at')]
    private \DateTimeImmutable $createdAt;

    public function getId(): string
    {
        return $this->id;
    }

    public function setId(string $id): void
    {
        $this->id = $id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    public function setCreatedAt(\DateTimeImmutable $createdAt): void
    {
        $this->createdAt = $createdAt;
    }
}

