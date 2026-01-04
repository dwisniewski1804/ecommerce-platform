<?php
declare(strict_types=1);

namespace App\Cart\Domain;

use App\Shared\Domain\Money;

/**
 * Cart Domain Entity - Pure business logic, no framework dependencies
 */
class Cart
{
    private string $id;
    private \DateTimeImmutable $createdAt;
    /** @var \App\Cart\Domain\CartItem[] */
    private array $items = [];

    public function __construct()
    {
        $this->id = (string) \Symfony\Component\Uid\Uuid::v4();
        $this->createdAt = new \DateTimeImmutable();
    }

    public function getId(): string
    {
        return $this->id;
    }

    public function getCreatedAt(): \DateTimeImmutable
    {
        return $this->createdAt;
    }

    /**
     * @return \App\Cart\Domain\CartItem[]
     */
    public function getItems(): array
    {
        return $this->items;
    }

    public function addItem(\App\Product\Domain\Product $product, int $quantity): void
    {
        // Business rule: max 3 distinct products
        if ($this->getDistinctProductCount() >= 3 && !$this->hasProduct($product)) {
            throw new \DomainException('Cart can contain at most 3 distinct products');
        }

        // Business rule: quantity must be 1-10
        if ($quantity < 1 || $quantity > 10) {
            throw new \DomainException('Quantity must be between 1 and 10');
        }

        $existingItem = $this->findItemByProduct($product);
        if ($existingItem) {
            // Increment quantity when adding the same product again
            $newQuantity = $existingItem->getQuantity() + $quantity;
            
            // Ensure new quantity doesn't exceed maximum of 10
            if ($newQuantity > 10) {
                throw new \DomainException('Quantity cannot exceed 10. Current quantity: ' . $existingItem->getQuantity() . ', trying to add: ' . $quantity);
            }
            
            $existingItem->setQuantity($newQuantity);
        } else {
            $cartItem = new \App\Cart\Domain\CartItem($this, $product, $quantity);
            $this->items[] = $cartItem;
        }
    }

    public function removeItem(\App\Product\Domain\Product $product): void
    {
        $this->items = array_filter(
            $this->items,
            fn(\App\Cart\Domain\CartItem $item) => $item->getProduct()->getId() !== $product->getId()
        );
        $this->items = array_values($this->items); // Re-index array
    }

    public function hasProduct(\App\Product\Domain\Product $product): bool
    {
        return $this->findItemByProduct($product) !== null;
    }

    public function getDistinctProductCount(): int
    {
        return count($this->items);
    }

    public function calculateTotalPrice(): Money
    {
        $total = Money::zero();
        foreach ($this->items as $item) {
            $total = $total->add($item->getLineTotal());
        }
        return $total;
    }

    /**
     * @deprecated Use calculateTotalPrice() instead
     */
    public function calculateTotalPriceCents(): int
    {
        return $this->calculateTotalPrice()->getCents();
    }

    private function findItemByProduct(\App\Product\Domain\Product $product): ?\App\Cart\Domain\CartItem
    {
        foreach ($this->items as $item) {
            if ($item->getProduct()->getId() === $product->getId()) {
                return $item;
            }
        }
        return null;
    }
}

