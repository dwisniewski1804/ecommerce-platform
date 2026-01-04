<?php
declare(strict_types=1);

namespace App\Product\Application\Command;

use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;
use App\Shared\Domain\Money;

final class UpdateProductHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(CommandInterface $command): \App\Product\Domain\Product
    {
        assert($command instanceof UpdateProductCommand);

        $product = $this->productRepository->findById($command->id);
        if (!$product) {
            throw new \DomainException('Product not found');
        }

        if ($command->title !== null) {
            // Check for duplicate title (excluding current product)
            $existing = $this->productRepository->findByTitle($command->title);
            if ($existing && $existing->getId() !== $command->id) {
                throw new \DomainException('Product with this title already exists');
            }
            $product->setTitle($command->title);
        }

        if ($command->priceCents !== null) {
            $product->setPrice(Money::fromCents($command->priceCents));
        }

        $this->productRepository->save($product);

        return $product;
    }
}

