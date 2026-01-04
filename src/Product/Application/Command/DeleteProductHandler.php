<?php
declare(strict_types=1);

namespace App\Product\Application\Command;

use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;

final class DeleteProductHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(CommandInterface $command): mixed
    {
        assert($command instanceof DeleteProductCommand);

        $product = $this->productRepository->findById($command->id);
        if (!$product) {
            throw new \DomainException('Product not found');
        }

        $this->productRepository->delete($product);
        
        return null;
    }
}

