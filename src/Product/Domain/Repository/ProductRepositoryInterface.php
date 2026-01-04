<?php
declare(strict_types=1);

namespace App\Product\Domain\Repository;

use App\Product\Domain\Product;

/**
 * Product Repository Port (Interface) - Defined in Domain
 */
interface ProductRepositoryInterface
{
    public function save(Product $product): void;

    public function findById(string $id): ?Product;

    public function findByTitle(string $title): ?Product;

    /**
     * @param array{title?: string, minPrice?: int, maxPrice?: int} $filters
     * @return array{items: Product[], total: int}
     */
    public function findPaginated(int $page, int $pageSize = 20, array $filters = []): array;

    public function delete(Product $product): void;
}

