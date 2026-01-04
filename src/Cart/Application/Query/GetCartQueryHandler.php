<?php
declare(strict_types=1);

namespace App\Cart\Application\Query;

use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Shared\Application\Query\QueryInterface;

final class GetCartQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(QueryInterface $query): \App\Cart\Domain\Cart
    {
        assert($query instanceof GetCartQuery);

        $cart = $this->cartRepository->findById($query->cartId);
        if (!$cart) {
            throw new \DomainException('Cart not found');
        }

        // Validate and remove items with non-existent products
        $items = $cart->getItems();
        $validItems = [];
        $hasInvalidItems = false;

        foreach ($items as $item) {
            $product = $this->productRepository->findById($item->getProduct()->getId());
            if ($product === null) {
                // Product doesn't exist - skip this item
                $hasInvalidItems = true;
                continue;
            }
            $validItems[] = $item;
        }

        // If any items were removed, update the cart
        if ($hasInvalidItems) {
            // Use reflection to update the cart's items array directly
            $reflection = new \ReflectionClass($cart);
            $itemsProperty = $reflection->getProperty('items');
            $itemsProperty->setAccessible(true);
            $itemsProperty->setValue($cart, $validItems);

            // Save the cleaned cart to persist the changes
            $this->cartRepository->save($cart);
        }

        return $cart;
    }
}

