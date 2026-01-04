<?php
declare(strict_types=1);

namespace App\Product\Application\Command;

use App\Shared\Application\Command\CommandInterface;

final readonly class UpdateProductCommand implements CommandInterface
{
    public function __construct(
        public string $id,
        public ?string $title = null,
        public ?int $priceCents = null
    ) {
    }
}

