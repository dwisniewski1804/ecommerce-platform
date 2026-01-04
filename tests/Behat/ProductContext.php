<?php
declare(strict_types=1);

namespace App\Tests\Behat;

use App\Application\Product\ProductService;
use Behat\Behat\Context\Context;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpKernel\KernelInterface;

class ProductContext implements Context
{

    protected ?KernelBrowser $client = null;
    protected ?array $lastResponse = null;
    protected ?string $lastProductId = null;
    protected ?ProductService $productService = null;
    protected ?KernelInterface $kernel = null;
    protected ?FeatureContext $featureContext = null;

    public function __construct(?KernelInterface $kernel = null)
    {
        $this->kernel = $kernel;
        if ($kernel) {
            $this->initializeServices($kernel);
            $this->featureContext = new FeatureContext($kernel);
            $this->featureContext->setProductContext($this);
        }
    }
    
    public function setLastProductId(string $productId): void
    {
        $this->lastProductId = $productId;
    }

    private function initializeServices(KernelInterface $kernel): void
    {
        $this->client = $kernel->getContainer()->get('test.client');
        $this->commandBus = $kernel->getContainer()->get(CommandBusInterface::class);
        $this->queryBus = $kernel->getContainer()->get(QueryBusInterface::class);
    }

    protected function ensureKernel(): void
    {
        if (!$this->kernel) {
            $this->kernel = new \App\Kernel('test', true);
            $this->kernel->boot();
            $this->initializeServices($this->kernel);
        }
    }

    /**
     * @When I create a product with title :title and price :price
     */
    public function iCreateAProductWithTitleAndPrice(string $title, int $price): void
    {
        $this->ensureKernel();
        $this->client->request('POST', '/api/v1/products', [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => $title,
            'price' => $price,
        ]));

        $this->lastResponse = json_decode($this->client->getResponse()->getContent(), true);
        if (isset($this->lastResponse['id'])) {
            $this->lastProductId = $this->lastResponse['id'];
        }
    }



    /**
     * @When I list products on page :page
     */
    public function iListProductsOnPage(int $page): void
    {
        $this->client->request('GET', "/products?page=$page");
        $this->lastResponse = json_decode($this->client->getResponse()->getContent(), true);
    }

    /**
     * @When I update the product with title :title and price :price
     */
    public function iUpdateTheProductWithTitleAndPrice(string $title, int $price): void
    {
        if (!$this->lastProductId) {
            throw new \RuntimeException('No product ID available');
        }

        $this->client->request('PATCH', "/products/{$this->lastProductId}", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'title' => $title,
            'price' => $price,
        ]));

        $this->lastResponse = json_decode($this->client->getResponse()->getContent(), true);
    }

    /**
     * @When I delete the product
     */
    public function iDeleteTheProduct(): void
    {
        if (!$this->lastProductId) {
            throw new \RuntimeException('No product ID available');
        }

        $this->client->request('DELETE', "/products/{$this->lastProductId}");
    }

    /**
     * @Then the response should contain a product with title :title and price :price
     */
    public function theResponseShouldContainAProductWithTitleAndPrice(string $title, int $price): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertEquals($title, $this->lastResponse['title']);
        \PHPUnit\Framework\Assert::assertEquals($price, $this->lastResponse['price']);
    }

    /**
     * @Then the product should have an id
     */
    public function theProductShouldHaveAnId(): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertArrayHasKey('id', $this->lastResponse);
        \PHPUnit\Framework\Assert::assertNotEmpty($this->lastResponse['id']);
    }

    /**
     * @Then the product should have title :title
     */
    public function theProductShouldHaveTitle(string $title): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertEquals($title, $this->lastResponse['title']);
    }

    /**
     * @Then the product should have price :price
     */
    public function theProductShouldHavePrice(int $price): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertEquals($price, $this->lastResponse['price']);
    }

    /**
     * @Then the product should not exist
     */
    public function theProductShouldNotExist(): void
    {
        if (!$this->lastProductId) {
            throw new \RuntimeException('No product ID available');
        }

        $this->client->request('GET', "/products/{$this->lastProductId}");
        \PHPUnit\Framework\Assert::assertEquals(404, $this->client->getResponse()->getStatusCode());
    }

    /**
     * @Then the response should contain :count items
     */
    public function theResponseShouldContainItems(int $count): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertCount($count, $this->lastResponse['items']);
    }

    /**
     * @Then the pagination page size should be :size
     */
    public function thePaginationPageSizeShouldBe(int $size): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertEquals($size, $this->lastResponse['pagination']['pageSize']);
    }

    /**
     * @Then the pagination total items should be :total
     */
    public function thePaginationTotalItemsShouldBe(int $total): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertEquals($total, $this->lastResponse['pagination']['totalItems']);
    }
}

