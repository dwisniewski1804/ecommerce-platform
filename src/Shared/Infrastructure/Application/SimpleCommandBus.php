<?php
declare(strict_types=1);

namespace App\Shared\Infrastructure\Application;

use App\Shared\Application\Command\CommandHandlerInterface;
use App\Shared\Application\Command\CommandInterface;
use App\Shared\Application\CommandBusInterface;
use Symfony\Component\DependencyInjection\ContainerInterface as SymfonyContainerInterface;

final class SimpleCommandBus implements CommandBusInterface
{
    public function __construct(
        private readonly SymfonyContainerInterface $container
    ) {
    }

    public function dispatch(CommandInterface $command): mixed
    {
        $commandClass = $command::class;
        // Convert "App\Product\Application\Command\CreateProductCommand" 
        // to "App\Product\Application\Command\CreateProductHandler"
        $handlerClass = preg_replace('/Command$/', 'Handler', $commandClass);

        // Try to get the handler - even if has() returns false, get() might work
        // because Symfony can inline services but still resolve them
        try {
            /** @var CommandHandlerInterface $handler */
            $handler = $this->container->get($handlerClass);
        } catch (\Symfony\Component\DependencyInjection\Exception\ServiceNotFoundException $e) {
            throw new \RuntimeException(
                "Handler not found for command: {$commandClass}. " .
                "Looking for: {$handlerClass}. " .
                "Original error: " . $e->getMessage()
            );
        }

        return $handler->handle($command);
    }
}

