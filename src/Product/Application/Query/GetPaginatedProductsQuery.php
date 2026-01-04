<?php
declare(strict_types=1);

namespace App\Product\Application\Query;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetPaginatedProductsQuery implements QueryInterface
{
    /**
     * @param array{title?: string, minPrice?: int, maxPrice?: int} $filters
     */
    public function __construct(
        public int $page,
        public int $pageSize = 20,
        public array $filters = []
    ) {
    }
}

