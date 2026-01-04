<?php
declare(strict_types=1);

namespace App\Cart\Domain\Repository;

use App\Cart\Domain\Cart;

/**
 * Cart Repository Port (Interface) - Defined in Domain
 */
interface CartRepositoryInterface
{
    public function save(Cart $cart): void;

    public function findById(string $id): ?Cart;

    public function delete(Cart $cart): void;
}

