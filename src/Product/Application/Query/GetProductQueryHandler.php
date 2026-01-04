<?php
declare(strict_types=1);

namespace App\Product\Application\Query;

use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Shared\Application\Query\QueryInterface;

final class GetProductQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(QueryInterface $query): \App\Product\Domain\Product
    {
        assert($query instanceof GetProductQuery);

        $product = $this->productRepository->findById($query->id);
        if (!$product) {
            throw new \DomainException('Product not found');
        }

        return $product;
    }
}

