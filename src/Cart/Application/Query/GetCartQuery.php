<?php
declare(strict_types=1);

namespace App\Cart\Application\Query;

use App\Shared\Application\Query\QueryInterface;

final readonly class GetCartQuery implements QueryInterface
{
    public function __construct(
        public string $cartId
    ) {
    }
}

