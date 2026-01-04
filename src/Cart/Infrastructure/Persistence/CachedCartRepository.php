<?php
declare(strict_types=1);

namespace App\Cart\Infrastructure\Persistence;

use App\Cart\Domain\Cart;
use App\Cart\Domain\CartItem;
use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Product\Domain\Product;
use App\Shared\Domain\Money;
use Psr\Cache\CacheItemPoolInterface;

/**
 * Cached Cart Repository Decorator
 * 
 * Wraps the CartRepository to add Redis caching for cart reads.
 * Cache is invalidated on save/delete operations.
 */
final class CachedCartRepository implements CartRepositoryInterface
{
    private const CACHE_KEY_PREFIX = 'cart_';
    private const CACHE_TTL = 3600; // 1 hour

    public function __construct(
        private readonly CartRepositoryInterface $repository,
        private readonly CacheItemPoolInterface $cache
    ) {
    }

    public function save(Cart $cart): void
    {
        // Save to database first
        $this->repository->save($cart);
        
        // Invalidate cache after save
        $this->invalidateCache($cart->getId());
    }

    public function findById(string $id): ?Cart
    {
        $cacheKey = $this->getCacheKey($id);
        $cacheItem = $this->cache->getItem($cacheKey);
        
        // Try to get from cache first
        if ($cacheItem->isHit()) {
            $cachedData = $cacheItem->get();
            if ($cachedData !== null) {
                return $this->deserializeCart($cachedData);
            }
        }
        
        // Cache miss - get from database
        $cart = $this->repository->findById($id);
        
        // Store in cache if found
        if ($cart !== null) {
            $cacheItem->set($this->serializeCart($cart));
            $cacheItem->expiresAfter(self::CACHE_TTL);
            $this->cache->save($cacheItem);
        } else {
            // Cache null result for a shorter time to avoid repeated DB queries for non-existent carts
            $cacheItem->set(null);
            $cacheItem->expiresAfter(300); // 5 minutes
            $this->cache->save($cacheItem);
        }
        
        return $cart;
    }

    public function delete(Cart $cart): void
    {
        // Delete from database
        $this->repository->delete($cart);
        
        // Invalidate cache
        $this->invalidateCache($cart->getId());
    }

    private function invalidateCache(string $cartId): void
    {
        $cacheKey = $this->getCacheKey($cartId);
        $this->cache->deleteItem($cacheKey);
    }

    private function getCacheKey(string $cartId): string
    {
        return self::CACHE_KEY_PREFIX . $cartId;
    }

    /**
     * Serialize cart to array for caching
     */
    private function serializeCart(Cart $cart): array
    {
        $items = [];
        foreach ($cart->getItems() as $item) {
            $items[] = [
                'id' => $item->getId(),
                'productId' => $item->getProduct()->getId(),
                'productTitle' => $item->getProduct()->getTitle(),
                'productPriceCents' => $item->getProduct()->getPrice()->getCents(),
                'quantity' => $item->getQuantity(),
                'lineTotalCents' => $item->getLineTotal()->getCents(),
            ];
        }

        return [
            'id' => $cart->getId(),
            'createdAt' => $cart->getCreatedAt()->format('c'),
            'items' => $items,
        ];
    }

    /**
     * Deserialize cart from cached array
     * Reconstructs the full domain object from cached data
     */
    private function deserializeCart(array $data): Cart
    {
        // Reconstruct cart domain object
        $cart = new Cart();
        $reflection = new \ReflectionClass($cart);
        
        // Set cart ID
        $idProperty = $reflection->getProperty('id');
        $idProperty->setAccessible(true);
        $idProperty->setValue($cart, $data['id']);
        
        // Set created at
        $createdAtProperty = $reflection->getProperty('createdAt');
        $createdAtProperty->setAccessible(true);
        $createdAtProperty->setValue($cart, new \DateTimeImmutable($data['createdAt']));
        
        // Reconstruct items
        $items = [];
        foreach ($data['items'] as $itemData) {
            // Reconstruct product (constructor takes title, price)
            $product = new Product(
                $itemData['productTitle'],
                Money::fromCents($itemData['productPriceCents'])
            );
            
            // Set product ID via reflection (since constructor generates new UUID)
            $productReflection = new \ReflectionClass($product);
            $productIdProperty = $productReflection->getProperty('id');
            $productIdProperty->setAccessible(true);
            $productIdProperty->setValue($product, $itemData['productId']);
            
            // Reconstruct cart item
            $cartItem = new CartItem($cart, $product, $itemData['quantity']);
            $itemReflection = new \ReflectionClass($cartItem);
            $idProperty = $itemReflection->getProperty('id');
            $idProperty->setAccessible(true);
            $idProperty->setValue($cartItem, $itemData['id']);
            
            $items[] = $cartItem;
        }
        
        // Set items
        $itemsProperty = $reflection->getProperty('items');
        $itemsProperty->setAccessible(true);
        $itemsProperty->setValue($cart, $items);
        
        return $cart;
    }
}

