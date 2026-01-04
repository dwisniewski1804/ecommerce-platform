<?php
declare(strict_types=1);

namespace App\Cart\Infrastructure\Persistence\Doctrine;

use App\Cart\Infrastructure\Persistence\Doctrine\CartEntity;
use App\Product\Infrastructure\Persistence\Doctrine\ProductEntity;
use Doctrine\ORM\Mapping as ORM;

/**
 * Doctrine Entity - Adapter for CartItem Domain Entity
 */
#[ORM\Entity]
#[ORM\Table(name: 'cart_items')]
#[ORM\UniqueConstraint(name: 'unique_cart_product', columns: ['cart_id', 'product_id'])]
class CartItemEntity
{
    #[ORM\Id]
    #[ORM\GeneratedValue]
    #[ORM\Column(type: 'integer')]
    private int $id;

    #[ORM\ManyToOne(targetEntity: 'App\Cart\Infrastructure\Persistence\Doctrine\CartEntity')]
    #[ORM\JoinColumn(name: 'cart_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private \App\Cart\Infrastructure\Persistence\Doctrine\CartEntity $cart;

    #[ORM\ManyToOne(targetEntity: 'App\Product\Infrastructure\Persistence\Doctrine\ProductEntity')]
    #[ORM\JoinColumn(name: 'product_id', referencedColumnName: 'id', nullable: false, onDelete: 'CASCADE')]
    private \App\Product\Infrastructure\Persistence\Doctrine\ProductEntity $product;

    #[ORM\Column(type: 'integer', name: 'qty')]
    private int $quantity;

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getCart(): \App\Cart\Infrastructure\Persistence\Doctrine\CartEntity
    {
        return $this->cart;
    }

    public function setCart(\App\Cart\Infrastructure\Persistence\Doctrine\CartEntity $cart): void
    {
        $this->cart = $cart;
    }

    public function getProduct(): \App\Product\Infrastructure\Persistence\Doctrine\ProductEntity
    {
        return $this->product;
    }

    public function setProduct(\App\Product\Infrastructure\Persistence\Doctrine\ProductEntity $product): void
    {
        $this->product = $product;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
    }
}

