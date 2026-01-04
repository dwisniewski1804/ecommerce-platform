<?php
declare(strict_types=1);

namespace App\Tests\Behat;

use Behat\Behat\Context\Context;
use Doctrine\ORM\EntityManagerInterface;
use Symfony\Component\HttpKernel\KernelInterface;

class FeatureContext implements Context
{
    protected ?KernelInterface $kernel = null;
    protected ?EntityManagerInterface $entityManager = null;

    public function __construct(?KernelInterface $kernel = null)
    {
        if ($kernel) {
            $this->kernel = $kernel;
        }
    }

    /**
     * @BeforeScenario
     */
    public function cleanDatabase(): void
    {
        $this->ensureKernel();
        $this->entityManager = $this->kernel->getContainer()->get('doctrine')->getManager();
        $connection = $this->entityManager->getConnection();

        try {
            $connection->executeStatement('PRAGMA foreign_keys = OFF');
            $connection->executeStatement('DELETE FROM cart_items');
            $connection->executeStatement('DELETE FROM carts');
            $connection->executeStatement('DELETE FROM products');
            $connection->executeStatement('DELETE FROM sqlite_sequence WHERE name IN (\'cart_items\')');
            $connection->executeStatement('PRAGMA foreign_keys = ON');
        } catch (\Exception $e) {
            // Ignore errors
        }

        $this->entityManager->clear();
    }

    /**
     * @Given a product with title :title and price :price exists
     */
    public function aProductWithTitleAndPriceExists(string $title, int $price): void
    {
        $this->ensureKernel();
        $commandBus = $this->kernel->getContainer()->get(\App\Application\Common\CommandBusInterface::class);
        $command = new \App\Application\Product\Command\CreateProductCommand($title, $price);
        $product = $commandBus->dispatch($command);
        
        // Store product ID for ProductContext if it exists
        if (isset($this->productContext)) {
            $this->productContext->setLastProductId($product->getId());
        }
    }
    
    public function setProductContext($productContext): void
    {
        $this->productContext = $productContext;
    }

    /**
     * @Given I have created :count products
     */
    public function iHaveCreatedProducts(int $count): void
    {
        $this->ensureKernel();
        $commandBus = $this->kernel->getContainer()->get(\App\Application\Common\CommandBusInterface::class);
        for ($i = 1; $i <= $count; $i++) {
            $command = new \App\Application\Product\Command\CreateProductCommand("Product $i", 1000 * $i);
            $commandBus->dispatch($command);
        }
    }

    /**
     * @Then the response status should be :status
     */
    public function theResponseStatusShouldBe(int $status): void
    {
        $this->ensureKernel();
        $client = $this->kernel->getContainer()->get('test.client');
        \PHPUnit\Framework\Assert::assertEquals($status, $client->getResponse()->getStatusCode());
    }

    /**
     * @Then the response should contain error code :code
     */
    public function theResponseShouldContainErrorCode(string $code): void
    {
        $this->ensureKernel();
        $client = $this->kernel->getContainer()->get('test.client');
        $response = json_decode($client->getResponse()->getContent(), true);
        \PHPUnit\Framework\Assert::assertArrayHasKey('error', $response);
        \PHPUnit\Framework\Assert::assertEquals($code, $response['error']['code']);
    }

    protected function ensureKernel(): void
    {
        if (!$this->kernel) {
            $this->kernel = new \App\Kernel('test', true);
            $this->kernel->boot();
        } elseif (!$this->kernel->getContainer()) {
            $this->kernel->boot();
        }
    }
}

