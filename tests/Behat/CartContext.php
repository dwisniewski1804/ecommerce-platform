<?php
declare(strict_types=1);

namespace App\Tests\Behat;

use App\Application\Cart\CartService;
use App\Application\Product\ProductService;
use Behat\Behat\Context\Context;
use Symfony\Bundle\FrameworkBundle\KernelBrowser;
use Symfony\Component\HttpKernel\KernelInterface;

class CartContext implements Context
{

    protected ?KernelBrowser $client = null;
    protected ?array $lastResponse = null;
    protected ?string $lastCartId = null;
    protected array $productIds = [];
    protected ?CartService $cartService = null;
    protected ?ProductService $productService = null;
    protected ?KernelInterface $kernel = null;

    public function __construct(?KernelInterface $kernel = null)
    {
        $this->kernel = $kernel;
        if ($kernel) {
            $this->initializeServices($kernel);
        }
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
     * @When I create a cart
     */
    public function iCreateACart(): void
    {
        $this->client->request('POST', '/api/v1/carts');
        $this->lastResponse = json_decode($this->client->getResponse()->getContent(), true);
        if (isset($this->lastResponse['cartId'])) {
            $this->lastCartId = $this->lastResponse['cartId'];
        }
    }

    /**
     * @Given a cart exists
     */
    public function aCartExists(): void
    {
        $this->ensureKernel();
        $command = new CreateCartCommand();
        $cart = $this->commandBus->dispatch($command);
        $this->lastCartId = $cart->getId();
    }


    /**
     * @Given I have created :count products for cart
     */
    public function iHaveCreatedProductsForCart(int $count): void
    {
        $this->ensureKernel();
        for ($i = 1; $i <= $count; $i++) {
            $command = new CreateProductCommand("Product $i", 1000 * $i);
            $product = $this->commandBus->dispatch($command);
            $this->productIds["Product $i"] = $product->getId();
        }
    }

    /**
     * @When I add product to cart with quantity :qty
     */
    public function iAddProductToCartWithQuantity(int $qty): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productId = reset($this->productIds);
        if (!$productId) {
            throw new \RuntimeException('No product ID available');
        }

        $this->client->request('POST', "/carts/{$this->lastCartId}/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $productId,
            'qty' => $qty,
        ]));
    }

    /**
     * @Given the product is in the cart with quantity :qty
     */
    public function theProductIsInTheCartWithQuantity(int $qty): void
    {
        $this->ensureKernel();
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productId = reset($this->productIds);
        if (!$productId) {
            throw new \RuntimeException('No product ID available');
        }

        $command = new AddItemToCartCommand($this->lastCartId, $productId, $qty);
        $this->commandBus->dispatch($command);
    }

    /**
     * @Given I have added :count products to the cart
     */
    public function iHaveAddedProductsToTheCart(int $count): void
    {
        $this->ensureKernel();
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productIds = array_values($this->productIds);
        for ($i = 0; $i < $count && $i < count($productIds); $i++) {
            $command = new AddItemToCartCommand($this->lastCartId, $productIds[$i], 1);
            $this->commandBus->dispatch($command);
        }
    }

    /**
     * @Given I have added product :index to cart with quantity :qty
     */
    public function iHaveAddedProductToCartWithQuantity(int $index, int $qty): void
    {
        $this->ensureKernel();
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productIds = array_values($this->productIds);
        if (!isset($productIds[$index - 1])) {
            throw new \RuntimeException("Product index $index not found");
        }

        $command = new AddItemToCartCommand($this->lastCartId, $productIds[$index - 1], $qty);
        $this->commandBus->dispatch($command);
    }

    /**
     * @When I try to add the :ordinal product to the cart
     */
    public function iTryToAddTheOrdinalProductToTheCart(string $ordinal): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productIds = array_values($this->productIds);
        $index = $this->ordinalToIndex($ordinal);
        if (!isset($productIds[$index])) {
            throw new \RuntimeException("Product index $index not found");
        }

        $this->client->request('POST', "/carts/{$this->lastCartId}/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $productIds[$index],
            'qty' => 1,
        ]));
    }

    /**
     * @When I try to add product to cart with quantity :qty
     */
    public function iTryToAddProductToCartWithQuantity(int $qty): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productId = reset($this->productIds);
        if (!$productId) {
            throw new \RuntimeException('No product ID available');
        }

        $this->client->request('POST', "/carts/{$this->lastCartId}/items", [], [], [
            'CONTENT_TYPE' => 'application/json',
        ], json_encode([
            'productId' => $productId,
            'qty' => $qty,
        ]));
    }

    /**
     * @When I remove the product from the cart
     */
    public function iRemoveTheProductFromTheCart(): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $productId = reset($this->productIds);
        if (!$productId) {
            throw new \RuntimeException('No product ID available');
        }

        $this->client->request('DELETE', "/carts/{$this->lastCartId}/items/{$productId}");
    }

    /**
     * @When I get the cart
     */
    public function iGetTheCart(): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $this->client->request('GET', "/carts/{$this->lastCartId}");
        $this->lastResponse = json_decode($this->client->getResponse()->getContent(), true);
    }

    /**
     * @Then the response should contain a cart ID
     */
    public function theResponseShouldContainACartId(): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        \PHPUnit\Framework\Assert::assertArrayHasKey('cartId', $this->lastResponse);
        \PHPUnit\Framework\Assert::assertNotEmpty($this->lastResponse['cartId']);
    }

    /**
     * @Then the cart should contain :count item(s)
     */
    public function theCartShouldContainItems(int $count): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $this->client->request('GET', "/carts/{$this->lastCartId}");
        $response = json_decode($this->client->getResponse()->getContent(), true);
        \PHPUnit\Framework\Assert::assertCount($count, $response['items']);
    }

    /**
     * @Then the cart should contain the product with quantity :qty
     */
    public function theCartShouldContainTheProductWithQuantity(int $qty): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $this->client->request('GET', "/carts/{$this->lastCartId}");
        $response = json_decode($this->client->getResponse()->getContent(), true);
        $productId = reset($this->productIds);

        foreach ($response['items'] as $item) {
            if ($item['productId'] === $productId) {
                \PHPUnit\Framework\Assert::assertEquals($qty, $item['qty']);
                return;
            }
        }

        throw new \RuntimeException('Product not found in cart');
    }

    /**
     * @Then the cart total price should be :total
     */
    public function theCartTotalPriceShouldBe(int $total): void
    {
        if (!$this->lastCartId) {
            throw new \RuntimeException('No cart ID available');
        }

        $this->client->request('GET', "/carts/{$this->lastCartId}");
        $response = json_decode($this->client->getResponse()->getContent(), true);
        \PHPUnit\Framework\Assert::assertEquals($total, $response['totalPrice']);
    }

    /**
     * @Then the cart total price should be calculated correctly
     */
    public function theCartTotalPriceShouldBeCalculatedCorrectly(): void
    {
        if (!$this->lastResponse) {
            throw new \RuntimeException('No response available');
        }

        $calculatedTotal = 0;
        foreach ($this->lastResponse['items'] as $item) {
            $calculatedTotal += $item['lineTotal'];
        }

        \PHPUnit\Framework\Assert::assertEquals($calculatedTotal, $this->lastResponse['totalPrice']);
    }

    private function ordinalToIndex(string $ordinal): int
    {
        $ordinals = ['1st' => 0, '2nd' => 1, '3rd' => 2, '4th' => 3, '5th' => 4];
        return $ordinals[$ordinal] ?? (int) $ordinal - 1;
    }
}

