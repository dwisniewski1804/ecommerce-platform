<?php
declare(strict_types=1);

namespace App\Product\Infrastructure\Persistence;

use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Product\Infrastructure\Persistence\Doctrine\ProductEntity;
use Doctrine\Bundle\DoctrineBundle\Repository\ServiceEntityRepository;
use Doctrine\Persistence\ManagerRegistry;

/**
 * Product Repository Adapter - Implements Domain Repository Interface using Doctrine
 */
class ProductRepository extends ServiceEntityRepository implements ProductRepositoryInterface
{
    public function __construct(ManagerRegistry $registry)
    {
        parent::__construct($registry, \App\Product\Infrastructure\Persistence\Doctrine\ProductEntity::class);
    }

    public function save(\App\Product\Domain\Product $product): void
    {
        $entity = $this->find($product->getId());
        
        if ($entity) {
            // Update existing
            $entity->setTitle($product->getTitle());
            $entity->setPriceCents($product->getPrice()->getCents());
            $entity->setUpdatedAt($product->getUpdatedAt());
        } else {
            // Create new
            $entity = ProductEntity::fromDomain($product);
            $this->getEntityManager()->persist($entity);
        }
        
        $this->getEntityManager()->flush();
    }

    public function findById(string $id): ?\App\Product\Domain\Product
    {
        $entity = $this->find($id);
        return $entity ? $entity->toDomain() : null;
    }

    public function findByTitle(string $title): ?\App\Product\Domain\Product
    {
        $entity = $this->findOneBy(['title' => $title]);
        return $entity ? $entity->toDomain() : null;
    }

    /**
     * @param array{title?: string, minPrice?: int, maxPrice?: int} $filters
     * @return array{items: \App\Product\Domain\Product[], total: int}
     */
    public function findPaginated(int $page, int $pageSize = 20, array $filters = []): array
    {
        $qb = $this->createQueryBuilder('p');

        // Apply filters
        if (!empty($filters['title'])) {
            $qb->andWhere('p.title LIKE :title')
                ->setParameter('title', '%' . $filters['title'] . '%');
        }

        if (isset($filters['minPrice'])) {
            $qb->andWhere('p.priceCents >= :minPrice')
                ->setParameter('minPrice', $filters['minPrice']);
        }

        if (isset($filters['maxPrice'])) {
            $qb->andWhere('p.priceCents <= :maxPrice')
                ->setParameter('maxPrice', $filters['maxPrice']);
        }

        // Count total with filters (before adding orderBy for PostgreSQL compatibility)
        $countQb = clone $qb;
        $total = (int) $countQb->select('COUNT(p.id)')
            ->getQuery()
            ->getSingleScalarResult();

        // Add ordering for paginated results
        $qb->orderBy('p.createdAt', 'DESC');

        // Get paginated results
        $entities = $qb->select('p')
            ->setFirstResult(($page - 1) * $pageSize)
            ->setMaxResults($pageSize)
            ->getQuery()
            ->getResult();

        $items = array_map(function($entity) {
            return $entity->toDomain();
        }, $entities);

        return [
            'items' => $items,
            'total' => $total,
        ];
    }

    public function delete(\App\Product\Domain\Product $product): void
    {
        $entity = $this->find($product->getId());
        if ($entity) {
            $this->getEntityManager()->remove($entity);
            $this->getEntityManager()->flush();
        }
    }
}

