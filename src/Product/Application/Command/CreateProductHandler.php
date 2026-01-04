<?php
declare(strict_types=1);

namespace App\Product\Application\Command;

use App\Product\Domain\Repository\ProductRepositoryInterface;
use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;
use App\Shared\Domain\Money;

final class CreateProductHandler implements CommandHandlerInterface
{
    public function __construct(
        private readonly ProductRepositoryInterface $productRepository
    ) {
    }

    public function handle(CommandInterface $command): \App\Product\Domain\Product
    {
        assert($command instanceof CreateProductCommand);

        // Check for duplicate title
        if ($this->productRepository->findByTitle($command->title)) {
            throw new \DomainException('Product with this title already exists');
        }

        $price = Money::fromCents($command->priceCents);
        $product = new \App\Product\Domain\Product($command->title, $price);
        $this->productRepository->save($product);

        return $product;
    }
}
