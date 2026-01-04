<?php
declare(strict_types=1);

namespace App\Product\Application\Query;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetPaginatedProductsQuery implements QueryInterface
{
    public function __construct(
        public int $page,
        public int $pageSize = 20
    ) {
    }
}

