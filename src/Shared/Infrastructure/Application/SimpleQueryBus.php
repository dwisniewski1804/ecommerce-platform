<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Application;

use App\Shared\Application\Query\QueryHandlerInterface;
use App\Shared\Application\Query\QueryInterface;
use App\Shared\Application\QueryBusInterface;
use Symfony\Component\DependencyInjection\ContainerInterface as SymfonyContainerInterface;

final class SimpleQueryBus implements QueryBusInterface
{
    public function __construct(
        private readonly SymfonyContainerInterface $container
    ) {
    }

    public function dispatch(QueryInterface $query): mixed
    {
        $queryClass = $query::class;
        // Convert "App\Product\Application\Query\GetProductQuery" 
        // to "App\Product\Application\Query\GetProductQueryHandler"
        $handlerClass = preg_replace('/Query$/', 'QueryHandler', $queryClass);

        // Try to get the handler - even if has() returns false, get() might work
        // because Symfony can inline services but still resolve them
        try {
            /** @var QueryHandlerInterface $handler */
            $handler = $this->container->get($handlerClass);
        } catch (\Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException $e) {
            throw new \RuntimeException(
                "Handler not found for query: {$queryClass}. " .
                "Looking for: {$handlerClass}. " .
                "Original error: " . $e->getMessage()
            );
        }

        return $handler->handle($query);
    }
}

