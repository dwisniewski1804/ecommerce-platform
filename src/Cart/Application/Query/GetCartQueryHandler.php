<?php
declare(strict_types=1);

namespace App\Cart\Application\Query;

use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Shared\Application\Query\QueryHandlerInterface;
use App\Shared\Application\Query\QueryInterface;

final class GetCartQueryHandler implements QueryHandlerInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository
    ) {
    }

    public function handle(QueryInterface $query): \App\Cart\Domain\Cart
    {
        assert($query instanceof GetCartQuery);

        $cart = $this->cartRepository->findById($query->cartId);
        if (!$cart) {
            throw new \DomainException('Cart not found');
        }

        return $cart;
    }
}

