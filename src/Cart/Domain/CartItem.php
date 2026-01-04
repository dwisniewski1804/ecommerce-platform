<?php
declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\Money;

/**
 * CartItem Domain Entity - Pure business logic
 */
class CartItem
{
    private int $id;
    private \App\Cart\Domain\Cart $cart;
    private \App\Product\Domain\Product $product;
    private int $quantity;

    public function __construct(\App\Cart\Domain\Cart $cart, \App\Product\Domain\Product $product, int $quantity)
    {
        $this->cart = $cart;
        $this->product = $product;
        $this->quantity = $quantity;
    }

    public function getId(): int
    {
        return $this->id;
    }

    public function setId(int $id): void
    {
        $this->id = $id;
    }

    public function getCart(): \App\Cart\Domain\Cart
    {
        return $this->cart;
    }

    public function getProduct(): \App\Product\Domain\Product
    {
        return $this->product;
    }

    public function getQuantity(): int
    {
        return $this->quantity;
    }

    public function setQuantity(int $quantity): void
    {
        $this->quantity = $quantity;
    }

    public function getLineTotal(): Money
    {
        return $this->product->getPrice()->multiply($this->quantity);
    }

    /**
     * @deprecated Use getLineTotal() instead
     */
    public function getLineTotalCents(): int
    {
        return $this->getLineTotal()->getCents();
    }
}

