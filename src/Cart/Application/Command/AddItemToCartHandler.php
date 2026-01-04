<?php
declare(strict_types=1);

namespace App\Cart\Application\Command;

use App\Cart\Domain\Repository\CartRepositoryInterface;
use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;

final class AddItemToCartHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly CartRepositoryInterface $cartRepository,
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(CommandInterface $command): mixed
    {
        assert($command instanceof AddItemToCartCommand);

        $cart = $this->cartRepository->findById($command->cartId);
        if (!$cart) {
            throw new \DomainException('Cart not found');
        }

        $product = $this->productRepository->findById($command->productId);
        if (!$product) {
            throw new \DomainException('Product not found');
        }

        $cart->addItem($product, $command->quantity);
        $this->cartRepository->save($cart);
        
        return null;
    }
}

