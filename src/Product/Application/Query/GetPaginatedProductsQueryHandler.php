<?php
declare(strict_types=1);

namespace App\Product\Application\Query;

use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Shared\Application\Query\QueryInterface;

final class GetPaginatedProductsQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(QueryInterface $query): array
    {
        assert($query instanceof GetPaginatedProductsQuery);

        return $this->productRepository->findPaginated($query->page, $query->pageSize, $query->filters);
    }
}

