<?php
declare(strict_types=1);

namespace App\Cart\Application\Command;

use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;

final class CreateCartHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository
    ) {
    }

    public function handle(CommandInterface $command): \App\Cart\Domain\Cart
    {
        assert($command instanceof CreateCartCommand);

        $cart = new \App\Cart\Domain\Cart();
        $this->cartRepository->save($cart);

        return $cart;
    }
}

