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
     * @return array{items: Product[], total: int}
     */
    public function findPaginated(int $page, int $pageSize = 3): array;

    public function delete(Product $product): void;
}

