<?php
declare(strict_types=1);

namespace App\Cart\Infrastructure\Persistence;

use App\Cart\Domain\Repository\CartRepositoryInterface;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Cart Repository Adapter - Implements Domain Repository Interface using Doctrine
 */
class CartRepository extends ServiceEntityRepository implements CartRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, \App\Cart\Infrastructure\Persistence\Doctrine\CartEntity::class);
    }

    public function save(\App\Cart\Domain\Cart $cart): void
    {
        $em = $this->getEntityManager();
        
        // Find or create cart entity
        $cartEntity = $em->find(\App\Cart\Infrastructure\Persistence\Doctrine\CartEntity::class, $cart->getId());
        if (!$cartEntity) {
            $cartEntity = new \App\Cart\Infrastructure\Persistence\Doctrine\CartEntity();
            $cartEntity->setId($cart->getId());
            $cartEntity->setCreatedAt($cart->getCreatedAt());
            $em->persist($cartEntity);
        }

        // Get product repository for lookups
        $productRepo = $em->getRepository(\App\Product\Infrastructure\Persistence\Doctrine\ProductEntity::class);
        
        // Remove existing items first
        $existingItems = $em->getRepository(\App\Cart\Infrastructure\Persistence\Doctrine\CartItemEntity::class)->findBy(['cart' => $cartEntity]);
        foreach ($existingItems as $item) {
            $em->remove($item);
        }
        $em->flush(); // Flush removals first

        // Add current items
        foreach ($cart->getItems() as $domainItem) {
            $productEntity = $productRepo->find($domainItem->getProduct()->getId());
            if (!$productEntity) {
                throw new \RuntimeException('Product not found in database: ' . $domainItem->getProduct()->getId());
            }

            $itemEntity = new \App\Cart\Infrastructure\Persistence\Doctrine\CartItemEntity();
            $itemEntity->setCart($cartEntity);
            $itemEntity->setProduct($productEntity);
            $itemEntity->setQuantity($domainItem->getQuantity());
            $em->persist($itemEntity);
        }

        $em->flush();
    }

    public function findById(string $id): ?\App\Cart\Domain\Cart
    {
        $cartEntity = $this->find($id);
        if (!$cartEntity) {
            return null;
        }

        return $this->toDomain($cartEntity);
    }

    public function delete(\App\Cart\Domain\Cart $cart): void
    {
        $cartEntity = $this->find($cart->getId());
        if ($cartEntity) {
            $this->getEntityManager()->remove($cartEntity);
            $this->getEntityManager()->flush();
        }
    }

    private function toDomain(\App\Cart\Infrastructure\Persistence\Doctrine\CartEntity $cartEntity): \App\Cart\Domain\Cart
    {
        $cart = new \App\Cart\Domain\Cart();
        $reflection = new \ReflectionClass($cart);
        
        $idProperty = $reflection->getProperty('id');
        $idProperty->setAccessible(true);
        $idProperty->setValue($cart, $cartEntity->getId());
        
        $createdAtProperty = $reflection->getProperty('createdAt');
        $createdAtProperty->setAccessible(true);
        $createdAtProperty->setValue($cart, $cartEntity->getCreatedAt());

        // Load items
        $itemEntities = $this->getEntityManager()
            ->getRepository(\App\Cart\Infrastructure\Persistence\Doctrine\CartItemEntity::class)
            ->findBy(['cart' => $cartEntity]);

        $items = [];
        
        foreach ($itemEntities as $itemEntity) {
            $productEntity = $itemEntity->getProduct();
            $productDomain = $productEntity->toDomain();
            
            $cartItem = new \App\Cart\Domain\CartItem($cart, $productDomain, $itemEntity->getQuantity());
            $itemReflection = new \ReflectionClass($cartItem);
            $idProperty = $itemReflection->getProperty('id');
            $idProperty->setAccessible(true);
            $idProperty->setValue($cartItem, $itemEntity->getId());
            
            $items[] = $cartItem;
        }

        $itemsProperty = $reflection->getProperty('items');
        $itemsProperty->setAccessible(true);
        $itemsProperty->setValue($cart, $items);

        return $cart;
    }
}
